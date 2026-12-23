<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class AccumulatorBundle extends Model
{
    protected $fillable = ['type', 'date', 'combined_odds', 'locked_at', 'status', 'settled_at'];

    protected $casts = [
        'date' => 'date',
        'combined_odds' => 'float',
        'locked_at' => 'datetime',
        'settled_at' => 'datetime',
    ];

    public const TYPE_BANKER_2 = 'banker_2';

    public const TYPE_ODDS_5_1 = 'odds_5_1';

    public const TYPE_ODDS_5_2 = 'odds_5_2';

    /** Replaced by the two 5 Odds slips on 2026-12-23; its past slips stay on the record. */
    public const TYPE_ODDS_10 = 'odds_10';

    /** The VIP slips, in the order they are shown. */
    public const COMBO_TYPES = [self::TYPE_BANKER_2, self::TYPE_ODDS_5_1, self::TYPE_ODDS_5_2, self::TYPE_ODDS_10];

    public const TYPE_WEEKEND_PICKS = 'weekend_picks';

    public const STATUS_PENDING = 'pending';

    public const STATUS_WON = 'won';

    public const STATUS_LOST = 'lost';

    public const STATUS_VOID = 'void';

    public function legs(): BelongsToMany
    {
        return $this->belongsToMany(Prediction::class, 'accumulator_bundle_legs')
            ->withPivot('position')
            ->orderByPivot('position');
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->whereDate('date', '>=', now(Prediction::displayTimezone())->toDateString())->orderBy('date');
    }

    /**
     * The VIP slips to show: today's first, then tomorrow's; 2 odds, then the 5 odds.
     *
     * @param  \Illuminate\Support\Collection<int, self>  $bundles
     */
    public static function comboSlips($bundles)
    {
        return $bundles->whereIn('type', self::COMBO_TYPES)
            ->filter(fn (self $b) => self::meetsRule($b->type, $b->combined_odds, $b->legs->count()))
            ->sortBy(fn (self $b) => [$b->date->toDateString(), array_search($b->type, self::COMBO_TYPES, true)])
            ->values();
    }

    /** The Banker 2 Odds record shown to visitors: the latest finished slip, won or lost, and the running count. */
    public static function bankerProof(): array
    {
        $graded = self::graded()->where('type', self::TYPE_BANKER_2);

        return [
            'latest' => (clone $graded)->with('legs')->first(),
            'won' => (clone $graded)->where('status', self::STATUS_WON)->count(),
            'graded' => $graded->count(),
        ];
    }

    /** Graded combos (won/lost) that met their rule, newest first: the public combo record. */
    public function scopeGraded(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_WON, self::STATUS_LOST])
            ->where(fn (Builder $q) => $q
                ->where(fn (Builder $b) => $b->where('type', self::TYPE_BANKER_2)
                    ->has('legs', '>=', \App\Services\BundleBuilder::BANKER_2['min_legs'])
                    ->has('legs', '<=', \App\Services\BundleBuilder::BANKER_2['max_legs']))
                ->orWhereIn('type', [self::TYPE_ODDS_5_1, self::TYPE_ODDS_5_2])
                ->orWhere(fn (Builder $b) => $b->where('type', self::TYPE_ODDS_10)
                    ->where('combined_odds', '>=', \App\Services\BundleBuilder::ODDS_10['low'] - 0.005)))
            ->orderByDesc('date');
    }

    /** Does a slip of this type meet the current rule (legs and odds)? */
    public static function meetsRule(string $type, ?float $odds, ?int $legs = null): bool
    {
        $rule = \App\Services\BundleBuilder::RULES[$type] ?? null;
        if ($rule === null) {
            return true;
        }
        if ($legs !== null && ($legs < $rule['min_legs'] || $legs > $rule['max_legs'])) {
            return false;
        }

        return $odds !== null && $odds >= $rule['low'] - 0.005 && $odds <= $rule['high'] + 0.005;
    }

    public function label(): string
    {
        return match ($this->type) {
            self::TYPE_BANKER_2 => 'Banker 2 Odds',
            self::TYPE_ODDS_5_1 => '5 Odds, slip 1',
            self::TYPE_ODDS_5_2 => '5 Odds, slip 2',
            self::TYPE_ODDS_10 => '10 Odds',
            self::TYPE_WEEKEND_PICKS => 'Top Weekend Picks',
            default => $this->type,
        };
    }

    public function strapline(): string
    {
        return match ($this->type) {
            self::TYPE_BANKER_2 => "Today's 3 or 4 strongest picks, combined (usually about 2.00 odds).",
            self::TYPE_ODDS_5_1, self::TYPE_ODDS_5_2 => "The next strongest picks, joined to at least 5.00 odds. No match is on two slips.",
            self::TYPE_ODDS_10 => "Today's confident picks combined to at least 10.00 odds, choosing the combination most likely to land together.",
            self::TYPE_WEEKEND_PICKS => "The strongest individual reads across this weekend's fixtures.",
            default => '',
        };
    }

    /** The model's estimate that every leg lands (product of leg probabilities). */
    public function modelChance(): ?float
    {
        if ($this->type === self::TYPE_WEEKEND_PICKS || $this->legs->isEmpty()) {
            return null;
        }

        return $this->legs->reduce(fn ($c, Prediction $p) => $c * (float) $p->predicted_probability, 1.0);
    }

    public function isLive(): bool
    {
        return $this->status === self::STATUS_PENDING
            && $this->legs->contains(fn (Prediction $p) => $p->kickoff && $p->kickoff->isPast());
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_WON => 'Won',
            self::STATUS_LOST => 'Lost',
            self::STATUS_VOID => 'Void',
            default => $this->isLive() ? 'In play' : 'Upcoming',
        };
    }

    /** won | lost | void | live | upcoming — used as a CSS modifier. */
    public function statusClass(): string
    {
        return $this->status === self::STATUS_PENDING ? ($this->isLive() ? 'live' : 'upcoming') : $this->status;
    }

    /** Per-leg state for the slip: won | lost | void | pending. */
    public static function legState(Prediction $p): string
    {
        if (! $p->settled_at) {
            return 'pending';
        }

        return $p->hit === null ? 'void' : ($p->hit ? 'won' : 'lost');
    }
}
