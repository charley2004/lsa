<?php

namespace App\Services;

use App\Models\Prediction;
use App\Models\StakeSetting;
use App\Models\StakeSlip;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The owner's private staking plan: builds the day's slips from Confident picks,
 * stakes them on paper, settles them, and records the ones the owner really placed.
 * Runs after every sync. It never contacts a bookmaker: the owner places each bet.
 *
 * Test record: every slip that reached its first kickoff, at the plan's stake and odds.
 * Real record: only slips marked as placed, at the owner's actual stake and odds.
 * The daily limit and "Stop everything" cover both. The pause level and the bank check
 * guard real money only, so a bad run can't cut the test record short.
 */
class Staking
{
    public const ODDS_5_TARGET = 5.0;

    /** Settled Bankers in the test record before the owner reviews the stakes. */
    public const REVIEW_AFTER = 50;

    public function __construct(private BundleBuilder $builder) {}

    public function run(): void
    {
        DB::transaction(function () {
            $settings = StakeSetting::locked();
            $today = Carbon::today(Prediction::displayTimezone());

            StakeSlip::with('legs')->whereNull('locked_at')->get()
                ->filter(fn (StakeSlip $s) => $s->hasStarted())
                ->each(fn (StakeSlip $s) => $s->update(['locked_at' => now()]));

            if ($settings->enabled) {
                $this->build($settings, $today);
            } else {
                StakeSlip::whereNull('locked_at')->delete();
            }
            $this->settle();
        });
    }

    private function build(StakeSetting $settings, Carbon $day): void
    {
        $slips = StakeSlip::with('legs')->whereDate('date', $day->toDateString())->get();
        [$fixed, $loose] = $slips->partition(fn (StakeSlip $s) => $s->locked_at !== null);
        $pool = $this->builder->pool($day)->reject(fn (Prediction $p) => $p->isNewMarket())->values();

        $wanted = [];
        if (! $fixed->contains('type', StakeSlip::TYPE_BANKER_2) && $legs = $this->builder->topPicks($pool, BundleBuilder::BANKER_2)) {
            $wanted[] = [StakeSlip::TYPE_BANKER_2, $legs];
        }
        foreach ($this->fives($pool, $fixed->where('type', StakeSlip::TYPE_ODDS_5)) as $legs) {
            $wanted[] = [StakeSlip::TYPE_ODDS_5, $legs];
        }

        $left = $settings->daily_limit - $fixed->sum('stake');
        $keep = $create = [];
        foreach ($wanted as [$type, $legs]) {
            $stake = $settings->stakeFor($type);
            if ($stake > $left) {
                continue;
            }
            $left -= $stake;
            // An unchanged slip keeps its row, so it isn't sent to the owner again.
            $same = $loose->first(fn (StakeSlip $s) => $s->type === $type
                && $s->legs->pluck('id')->sort()->values()->all() === $legs->pluck('id')->sort()->values()->all());
            if ($same) {
                $same->update(['stake' => $stake]);
                $keep[] = $same;
            } else {
                $create[] = [$type, $legs, $stake];
            }
        }

        $loose->whereNotIn('id', collect($keep)->pluck('id'))->each->delete();

        $taken = $fixed->concat($keep);
        foreach ($create as [$type, $legs, $stake]) {
            $number = $taken->contains(fn (StakeSlip $s) => $s->type === $type && $s->slip_number === 1) ? 2 : 1;
            $slip = StakeSlip::create([
                'date' => $day->toDateString(), 'type' => $type, 'slip_number' => $number,
                'combined_odds' => round(self::odds($legs), 2), 'stake' => $stake, 'status' => 'pending',
            ]);
            foreach ($legs->sortBy('kickoff')->values() as $i => $p) {
                $slip->legs()->attach($p->id, ['odds' => $p->odds, 'position' => $i]);
            }
            $taken->push($slip);
        }
    }

    /**
     * The 5-odds slips still to make: two if the picks allow, else one, else none.
     *
     * @return list<Collection<int, Prediction>>
     */
    private function fives(Collection $pool, Collection $fixed): array
    {
        if ($fixed->count() >= 2) {
            return [];
        }
        $match = fn (Prediction $p) => $p->home . '|' . $p->away;
        $used = $fixed->flatMap->legs->map($match)->all();
        $ranked = $pool->reject(fn (Prediction $p) => in_array($match($p), $used, true))
            ->sortByDesc('predicted_probability')->values();

        if ($fixed->isEmpty() && $pair = $this->deal($ranked, 2)) {
            return $pair;
        }

        return $this->deal($ranked, 1) ?? [];
    }

    /** Likeliest first, each pick to the slip with the lower odds, until every slip reaches 5.00. */
    private function deal(Collection $ranked, int $count): ?array
    {
        $slips = array_map(fn () => collect(), range(1, $count));
        foreach ($ranked as $p) {
            $odds = array_map(self::odds(...), $slips);
            $slips[array_search(min($odds), $odds, true)]->push($p);
            if (min(array_map(self::odds(...), $slips)) >= self::ODDS_5_TARGET - 1e-9) {
                return $slips;
            }
        }

        return null;
    }

    private static function odds(Collection $legs): float
    {
        return $legs->reduce(fn ($c, Prediction $p) => $c * $p->odds, 1.0);
    }

    /** Lost on the first losing leg, won when every leg wins; a void or missing result goes to the owner. */
    private function settle(): void
    {
        foreach (StakeSlip::with('legs')->whereIn('status', ['pending', 'review'])->whereNotNull('locked_at')->get() as $slip) {
            $open = $slip->legs->whereNull('settled_at');
            if ($slip->legs->contains(fn (Prediction $p) => $p->settled_at && $p->hit === false)) {
                $this->finish($slip, 'lost');
            } elseif ($open->isEmpty() && $slip->legs->every(fn (Prediction $p) => $p->hit === true)) {
                $this->finish($slip, 'won');
            } elseif ($open->isEmpty() || $open->contains(fn (Prediction $p) => $p->kickoff->lt(now()->subDays(Prediction::STALE_AFTER_DAYS)))) {
                $slip->update(['status' => 'review']);
            }
        }
    }

    /** $odds: what SportyBet settled a slip with a void leg at. */
    private function finish(StakeSlip $slip, string $status, ?float $odds = null): void
    {
        $pays = fn (int $stake, float $at) => match ($status) {
            'won' => round($stake * $at, 2),
            'void' => $stake,
            default => 0,
        };
        $slip->update([
            'status' => $status,
            'settled_at' => now(),
            'payout' => $pays($slip->stake, $odds ?? $slip->combined_odds),
            'actual_payout' => $slip->placed_at ? $pays($slip->actual_stake, $odds ?? $slip->actual_odds) : null,
        ] + ($odds ? ['combined_odds' => $odds] + ($slip->placed_at ? ['actual_odds' => $odds] : []) : []));
    }

    /** The owner's answer for a slip under review, following SportyBet's own result. */
    public function resolve(int $slipId, string $status, ?float $odds = null): void
    {
        DB::transaction(function () use ($slipId, $status, $odds) {
            StakeSetting::locked();
            $slip = StakeSlip::where('status', 'review')->find($slipId)
                ?? throw new DomainException('This slip is no longer waiting for review.');
            $this->finish($slip, $status, $status === 'won' ? $odds : null);
        });
    }

    /** Record that the owner has placed this slip. Refuses anything outside the money rules. */
    public function markPlaced(int $slipId, float $odds, int $stake): void
    {
        DB::transaction(function () use ($slipId, $odds, $stake) {
            $settings = StakeSetting::locked();
            $slip = StakeSlip::with('legs')->find($slipId)
                ?? throw new DomainException('This slip has changed since you opened it. Refresh and check the games again.');
            if ($slip->placed_at) {
                throw new DomainException('This slip is already marked as placed.');
            }
            if ($slip->status !== 'pending' || $slip->hasStarted()) {
                throw new DomainException('The first game has already started, so this slip can only count in the test record.');
            }
            if ($why = $this->blocked($settings, $stake, $slip->date)) {
                throw new DomainException($why);
            }
            $slip->update(['placed_at' => now(), 'locked_at' => $slip->locked_at ?? now(), 'actual_odds' => $odds, 'actual_stake' => $stake]);
        });
    }

    /** Why no real stake is allowed right now, or null when it is. */
    public function blocked(StakeSetting $settings, int $stake = 0, ?Carbon $day = null): ?string
    {
        $day ??= Carbon::today(Prediction::displayTimezone());
        $placed = StakeSlip::whereNotNull('placed_at');
        $bank = $this->record(true)['bank'];
        $free = $bank - (clone $placed)->whereIn('status', ['pending', 'review'])->sum('actual_stake');
        $today = (clone $placed)->whereDate('date', $day->toDateString())->sum('actual_stake');

        return match (true) {
            ! $settings->enabled => 'Everything is stopped. Press Start again first.',
            $bank <= $settings->pause_level => sprintf('Paused for your review: the real bank is %s. To carry on, lower the pause level in Settings.', self::naira($bank)),
            $stake > $free => sprintf('Full stop: the real bank has %s left, which can\'t cover this stake.', self::naira($free)),
            $today + $stake > $settings->daily_limit => sprintf('That would go past the daily limit of %s.', self::naira($settings->daily_limit)),
            default => null,
        };
    }

    /**
     * Bank, profit and win rate of one record. $real: the placed slips; otherwise the test record.
     *
     * @return array{bank: float, staked: float, profit: float, at_risk: float, losing_run: int, types: array<string, array>}
     */
    public function record(bool $real): array
    {
        [$stake, $payout, $odds] = $real ? ['actual_stake', 'actual_payout', 'actual_odds'] : ['stake', 'payout', 'combined_odds'];
        $slips = StakeSlip::whereNotNull($real ? 'placed_at' : 'locked_at')
            ->orderBy('date')->orderBy('type')->orderBy('slip_number')->get();
        $settled = $slips->whereNotNull('settled_at');
        $graded = $settled->whereIn('status', ['won', 'lost']);

        $run = $worst = 0;
        foreach ($graded as $s) {
            $run = $s->status === 'lost' ? $run + 1 : 0;
            $worst = max($worst, $run);
        }
        $profit = $settled->sum($payout) - $settled->sum($stake);

        return [
            'bank' => StakeSetting::current()->starting_bank + $profit,
            'staked' => $settled->sum($stake),
            'profit' => $profit,
            'at_risk' => $slips->whereNull('settled_at')->sum($stake),
            'losing_run' => $worst,
            'types' => collect([StakeSlip::TYPE_BANKER_2, StakeSlip::TYPE_ODDS_5])->mapWithKeys(function ($type) use ($graded, $odds) {
                $g = $graded->where('type', $type);

                return [$type => [
                    'won' => $won = $g->where('status', 'won')->count(),
                    'settled' => $n = $g->count(),
                    'rate' => $n ? 100 * $won / $n : null,
                    'break_even' => $n ? 100 / $g->avg($odds) : null,
                ]];
            })->all(),
        ];
    }

    /** The checkpoint on the first 50 settled Bankers in the test record. */
    public function checkpoint(): string
    {
        $first = StakeSlip::where('type', StakeSlip::TYPE_BANKER_2)->whereNotNull('locked_at')
            ->whereIn('status', ['won', 'lost'])->orderBy('date')->limit(self::REVIEW_AFTER)->pluck('status');
        $won = $first->filter(fn ($s) => $s === 'won')->count();

        return match (true) {
            $first->count() < self::REVIEW_AFTER => sprintf('%d of %d Bankers settled. Keep the stakes as they are until then.', $first->count(), self::REVIEW_AFTER),
            $won >= 28 => "First 50 Bankers: {$won} won, well above break-even. You can consider raising the stakes.",
            $won >= 23 => "First 50 Bankers: {$won} won, about break-even. Keep the same stakes and collect more results.",
            default => "First 50 Bankers: {$won} won, below break-even. Stop real stakes and keep the test record running.",
        } . ' Even 50 slips can be lucky or unlucky.';
    }

    public static function naira(float $amount): string
    {
        return ($amount < 0 ? '-' : '') . '₦' . number_format(abs($amount));
    }
}
