<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class StakeSlip extends Model
{
    public const TYPE_BANKER_2 = 'banker_2';

    public const TYPE_ODDS_5 = 'odds_5';

    /** Warn when the price has fallen by more than this share since the slip was built. */
    private const ODDS_DROP = 0.05;

    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
        'combined_odds' => 'float',
        'payout' => 'float',
        'actual_odds' => 'float',
        'actual_payout' => 'float',
        'locked_at' => 'datetime',
        'settled_at' => 'datetime',
        'placed_at' => 'datetime',
        'messaged_at' => 'datetime',
        'summarised_at' => 'datetime',
    ];

    public function legs(): BelongsToMany
    {
        return $this->belongsToMany(Prediction::class, 'stake_slip_legs')
            ->withPivot('odds', 'position')
            ->orderByPivot('position');
    }

    public function label(): string
    {
        return $this->type === self::TYPE_BANKER_2 ? 'Banker 2' : "5 odds, slip {$this->slip_number}";
    }

    public function hasStarted(): bool
    {
        return $this->legs->contains(fn (Prediction $p) => $p->kickoff && $p->kickoff->lte(now()));
    }

    /** Combined odds at the latest prices seen. */
    public function latestOdds(): float
    {
        return round($this->legs->reduce(fn ($c, Prediction $p) => $c * ($p->odds_latest ?: $p->pivot->odds), 1.0), 2);
    }

    /** The warning to show when $odds (default: the latest seen) is well below the slip's own odds. */
    public function oddsWarning(?float $odds = null): ?string
    {
        $odds ??= $this->latestOdds();

        return $odds < $this->combined_odds * (1 - self::ODDS_DROP)
            ? sprintf('Warning: the odds have dropped from %.2f to %.2f since this slip was built.', $this->combined_odds, $odds)
            : null;
    }
}
