<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** The one row of staking settings the owner edits in the admin area. */
class StakeSetting extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['enabled' => 'boolean', 'morning_sent_for' => 'date'];

    public static function current(): self
    {
        return self::query()->first() ?? self::create()->refresh();
    }

    /** Same row, held until the transaction ends, so a sync and a "Placed" tap can't overlap. */
    public static function locked(): self
    {
        self::current();

        return self::query()->lockForUpdate()->first();
    }

    public function stakeFor(string $type): int
    {
        return $type === StakeSlip::TYPE_BANKER_2 ? $this->banker_stake : $this->odds5_stake;
    }
}
