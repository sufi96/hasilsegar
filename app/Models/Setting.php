<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = [];

    /** Business figures from the final business plan. Admin can change them. */
    public const DEFAULTS = [
        'commission' => 20, 'loyal_12' => 18, 'loyal_24' => 16,
        'min_order' => 150, 'fee_door' => 25, 'fee_sub' => 20, 'fee_hub' => 10,
        'truck1_cost' => 650, 'truck1_cap' => 18, 'truck3_cost' => 1200, 'truck3_cap' => 55,
        'van_drop' => 16, 'pay_fee_pct' => 1.5,
    ];

    public static function number(string $key): float
    {
        $value = static::where('key', $key)->value('value') ?? self::DEFAULTS[$key] ?? null;

        if ($value === null) {
            throw new \InvalidArgumentException("Unknown setting: {$key}");
        }

        return (float) $value;
    }
}
