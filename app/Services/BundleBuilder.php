<?php

namespace App\Services;

use App\Models\AccumulatorBundle;
use App\Models\Prediction;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Builds the day's VIP slips (Banker 2 Odds, then two 5 Odds) plus the weekend
 * list, then grades past slips. Runs at the end of every algorithm sync
 * (PredictionSyncController@store).
 *
 * How the slips are chosen (owner, 2026-12-23: 2, 5, 5)
 *   One match is used once: a lost game can only sink one slip.
 *   1. Banker 2 Odds: the 3 strongest picks (4 if three don't reach 2.00).
 *   2. 5 Odds, slips 1 and 2: the next strongest, each pick going to the slip
 *      with the lower odds until both reach 5.00. Too few picks: one, or none.
 *   Strongest = Confident picks first (the proven record), then Lean, then New
 *   Market picks, each by probability. The last two only fill the gaps.
 *
 * Locking and grading
 *   A slip is rebuilt freely until 11:45 on its day, when the bot sends it to VIP
 *   (owner, 2026-12-23), or its first kickoff. From then on it is frozen
 *   (locked_at). A slip that was still missing can be made later. After every
 *   sync, pending slips are graded: lost as soon as any leg fails, won when
 *   every leg has landed. Nothing is padded: too few picks, no slip that day.
 */
class BundleBuilder
{
    public const RULES = [
        AccumulatorBundle::TYPE_BANKER_2 => self::BANKER_2,
        AccumulatorBundle::TYPE_ODDS_5_1 => self::ODDS_5,
        AccumulatorBundle::TYPE_ODDS_5_2 => self::ODDS_5,
        AccumulatorBundle::TYPE_ODDS_10 => self::ODDS_10,
    ];

    // Banker 2 Odds: the day's 3 most likely picks, plus the 4th if three
    // don't reach 2.00 (see topPicks). low/high only sanity-check a slip.
    public const BANKER_2 = ['min_legs' => 3, 'max_legs' => 4, 'low' => 1.30, 'high' => 4.00, 'target' => 2.0];

    public const ODDS_5 = ['min_legs' => 3, 'max_legs' => 12, 'low' => 5.0, 'high' => 15.0, 'target' => 5.0];

    // Not built since 2026-12-23 (two 5 Odds slips instead); kept so its public record stays.
    public const ODDS_10 = ['min_legs' => 3, 'max_legs' => 12, 'low' => 10.0, 'high' => 15.0, 'target' => 10.0];

    /** Fill thin days with New Market picks, whatever their chance: members pay for a slip every day (owner, 2026-12-24).
     *  For a while only: false = Confident and Lean alone. */
    private const BORROW_NEW_MARKETS = true;

    // The slips go to VIP and are booked at 09:00 Lagos (owner: 12:00 at the earliest): a leg that kicks off before then
    // (weekend J-League games at 05:00-08:00) put the slip "In play" before it could be booked.
    public const FIRST_KICKOFF = '12:00';

    /** Lagos time the day's slips stop changing. Keep equal to the Operator bot's VIP_POST_AT. */
    public const LOCK_AT = '11:45';

    public function rebuild(): void
    {
        // The visitor's calendar day (Lagos), not the server's UTC day.
        $today = Carbon::today(Prediction::displayTimezone());

        // Today's slips, plus tomorrow's so evening visitors see the next one.
        // Tomorrow's keep improving as more of its fixtures get scanned.
        foreach ([$today, $today->copy()->addDay()] as $day) {
            $this->buildSlips($day);
        }
        $this->buildWeekendPicks($today);
        $this->gradePending();
    }

    /** The day's open, priced picks, strongest first; one market per fixture. */
    public function pool(Carbon $day): Collection
    {
        return Prediction::query()
            ->open()
            ->whereIn('verdict', ['confident_pick', 'lean'])
            ->whereNotNull('odds')
            ->where('odds', '>', 1)
            ->whereNotNull('kickoff')
            ->where('kickoff', '>', now())
            // only that day's own fixtures (Lagos calendar day)
            ->where('kickoff', '>=', $day->copy()->setTimeFromTimeString(self::FIRST_KICKOFF)->utc())
            ->where('kickoff', '<=', $day->copy()->endOfDay()->utc())
            ->get()
            // One leg per fixture: two markets from one match aren't two
            // independent reads. Keep that fixture's most likely market.
            ->filter(fn (Prediction $p) => ! $p->isNewMarket() || (self::BORROW_NEW_MARKETS && self::bookable($p->market) && ! self::drifted($p)))
            ->sortBy([fn ($a, $b) => self::rank($a) <=> self::rank($b)])
            ->unique(self::match(...))
            ->values();
    }

    /** Confident, then Lean, then New Market; the likeliest first within each. */
    private static function rank(Prediction $p): array
    {
        return [$p->isNewMarket() ? 2 : ($p->verdict === 'confident_pick' ? 0 : 1), -(float) $p->predicted_probability, -(float) $p->skill];
    }

    public static function match(Prediction $p): string
    {
        return $p->home . '|' . $p->away;
    }

    /** A New Market chance is the bookmaker's own price, so a price that rose 10% means the pick got weaker since the scan. */
    private static function drifted(Prediction $p): bool
    {
        return $p->odds_latest > $p->odds * 1.10;
    }

    /** A new market Paripesa also offers: over/under (also as "0 to 4 goals"), team to score, win, win or draw, one-goal start. "1 to 4 goals" and the like are SportyBet's own. */
    private static function bookable(string $market): bool
    {
        return preg_match('/^(0 to \d|\d or more) goals in the match$| win, draw or lose by one$/i', $market)
            || preg_match('/(^| )(over|under) \d\.5 goals$| to score$| win$| win or draw$|^Either team to win/i', $market)
            && ! preg_match('/ (or|and) (?!draw$)/', $market);
    }

    /**
     * The slips still to make from $pool: the banker first, then up to two 5 Odds, no match on two slips.
     *
     * @param  Collection  $fixed  slips that can't change any more (->type and ->legs)
     * @return array{banker: ?Collection, fives: list<Collection>}
     */
    public function plan(Collection $pool, Collection $fixed): array
    {
        $without = fn (Collection $pool, ?Collection $legs) => $legs
            ? $pool->reject(fn (Prediction $p) => $legs->map(self::match(...))->contains(self::match($p)))->values()
            : $pool;
        [$bankers, $fives] = $fixed->partition(fn ($s) => $s->type === AccumulatorBundle::TYPE_BANKER_2);

        $pool = $without($pool, $fixed->flatMap->legs);
        $banker = $bankers->isEmpty() ? $this->topPicks($pool, self::BANKER_2) : null;
        $pool = $without($pool, $banker);

        return ['banker' => $banker, 'fives' => match ($fives->count()) {
            0 => $this->deal($pool, 2) ?? $this->deal($pool, 1) ?? [],
            1 => $this->deal($pool, 1) ?? [],
            default => [],
        }];
    }

    /** Strongest first, each pick to the slip with the lower odds, until every slip reaches 5.00. */
    private function deal(Collection $ranked, int $count): ?array
    {
        $slips = array_map(fn () => collect(), range(1, $count));
        foreach ($ranked->take($count * self::ODDS_5['max_legs']) as $p) {
            $odds = array_map(self::odds(...), $slips);
            $slips[array_search(min($odds), $odds, true)]->push($p);
            if (min(array_map(self::odds(...), $slips)) >= self::ODDS_5['target'] - 1e-9) {
                return $slips;
            }
        }

        return null;
    }

    public static function odds(Collection $legs): float
    {
        return $legs->reduce(fn ($c, Prediction $p) => $c * $p->odds, 1.0);
    }

    public static function lockTimePassed(Carbon $day): bool
    {
        return Carbon::parse($day->toDateString() . ' ' . self::LOCK_AT, Prediction::displayTimezone())->lte(now());
    }

    private function buildSlips(Carbon $day): void
    {
        $fives = [AccumulatorBundle::TYPE_ODDS_5_1, AccumulatorBundle::TYPE_ODDS_5_2];
        [$fixed, $loose] = AccumulatorBundle::with('legs')->whereDate('date', $day->toDateString())
            ->whereIn('type', AccumulatorBundle::COMBO_TYPES)->get()
            // A slip that doesn't meet its own rule is never frozen or graded; from
            // LOCK_AT or its first kickoff, a good one never changes.
            ->partition(fn (AccumulatorBundle $b) => AccumulatorBundle::meetsRule($b->type, $b->combined_odds, $b->legs->count())
                && ($b->locked_at || self::lockTimePassed($day) || $b->legs->contains(fn ($p) => $p->kickoff && $p->kickoff->lte(now()))));
        $fixed->whereNull('locked_at')->each->update(['locked_at' => now()]);
        $loose->each->delete();

        // A 10 Odds slip already in play keeps its games to itself, but isn't one of the two 5 Odds.
        $old = $fixed->where('type', AccumulatorBundle::TYPE_ODDS_10)->flatMap->legs->map(self::match(...));
        $pool = $this->pool($day)->reject(fn (Prediction $p) => $old->contains(self::match($p)))->values();
        $plan = $this->plan($pool, $fixed->where('type', '!=', AccumulatorBundle::TYPE_ODDS_10));

        if ($plan['banker']) {
            $this->replaceBundle(AccumulatorBundle::TYPE_BANKER_2, $day, $plan['banker']);
        }
        $open = array_values(array_diff($fives, $fixed->pluck('type')->all()));
        foreach ($plan['fives'] as $i => $legs) {
            $this->replaceBundle($open[$i], $day, $legs->sortBy('kickoff')->values());
        }
    }

    /**
     * Banker 2 Odds: the first 3 of the pool (strongest first, one per
     * fixture). If those three combine to under 2.00 odds, the 4th most likely
     * pick is added. The slip is published at its real combined odds; it is
     * never padded with a weaker pick just to reach 2.00.
     */
    public function topPicks(Collection $pool, array $rule): ?Collection
    {
        $ranked = $pool->values();
        if ($ranked->count() < $rule['min_legs']) {
            return null;
        }
        $legs = $ranked->take($rule['min_legs']);
        if (round(self::odds($legs), 2) < $rule['target'] && $ranked->count() > $rule['min_legs']) {
            $legs = $ranked->take($rule['max_legs']);
        }

        return $legs->sortBy('kickoff')->values();
    }

    private function buildWeekendPicks(Carbon $today): void
    {
        // Only a Fri/Sat/Sun product. Past weekends' rows are never shown
        // (AccumulatorBundle::scopeUpcoming), so they're left as they are.
        if (! $today->isFriday() && ! $today->isSaturday() && ! $today->isSunday()) {
            return;
        }

        $saturday = match (true) {
            $today->isSaturday() => $today->copy(),
            $today->isSunday() => $today->copy()->subDay(),
            default => $today->copy()->next(Carbon::SATURDAY), // Friday -> tomorrow
        };
        $sundayEnd = $saturday->copy()->addDay()->endOfDay();

        $picks = Prediction::query()
            ->open()
            ->whereIn('verdict', ['confident_pick', 'lean'])
            ->whereNotNull('kickoff')
            ->whereBetween('kickoff', [$saturday->copy()->startOfDay()->utc(), $sundayEnd->copy()->utc()])
            ->get()
            ->unique(fn (Prediction $p) => $p->home . '|' . $p->away)
            ->sortByDesc(fn (Prediction $p) => [$p->verdict === 'confident_pick' ? 1 : 0, $p->skill])
            ->take(5)
            ->values();

        $this->replaceBundle(AccumulatorBundle::TYPE_WEEKEND_PICKS, $saturday, $picks->isNotEmpty() ? $picks : null);
    }

    private function replaceBundle(string $type, Carbon $date, ?Collection $legs): void
    {
        $dateStr = $date->toDateString();

        AccumulatorBundle::where('type', $type)->whereDate('date', $dateStr)->delete();

        if ($legs === null || $legs->isEmpty()) {
            return;
        }

        $combinedOdds = $type === AccumulatorBundle::TYPE_WEEKEND_PICKS
            ? null
            : round(self::odds($legs), 2);

        $bundle = AccumulatorBundle::create([
            'type' => $type,
            'date' => $dateStr,
            'combined_odds' => $combinedOdds,
            'status' => AccumulatorBundle::STATUS_PENDING,
        ]);

        foreach ($legs->values() as $position => $prediction) {
            $bundle->legs()->attach($prediction->id, ['position' => $position]);
        }
    }

    /**
     * Lost as soon as any leg fails; won when every leg has landed. A leg
     * settled without a grade (postponed/void) drops out, as at a bookmaker.
     * Lost slips are looked at again: a leg's wrong result can be corrected later.
     */
    public function gradePending(): void
    {
        AccumulatorBundle::with('legs')
            ->whereIn('type', AccumulatorBundle::COMBO_TYPES)
            ->whereIn('status', [AccumulatorBundle::STATUS_PENDING, AccumulatorBundle::STATUS_LOST])
            ->get()
            ->filter(fn (AccumulatorBundle $b) => AccumulatorBundle::meetsRule($b->type, $b->combined_odds, $b->legs->count()))
            ->each(function (AccumulatorBundle $b) {
                $legs = $b->legs;
                if ($legs->isEmpty()) {
                    return;
                }
                $status = null;
                if ($legs->contains(fn ($p) => $p->settled_at && $p->hit === false)) {
                    $status = AccumulatorBundle::STATUS_LOST;
                } elseif ($legs->every(fn ($p) => $p->settled_at !== null)) {
                    $graded = $legs->filter(fn ($p) => $p->hit !== null);
                    $status = $graded->isEmpty() ? AccumulatorBundle::STATUS_VOID : AccumulatorBundle::STATUS_WON;
                }
                if ($status && $status !== $b->status) {
                    $b->update(['status' => $status, 'settled_at' => now(), 'locked_at' => $b->locked_at ?? now()]);
                }
            });
    }
}
