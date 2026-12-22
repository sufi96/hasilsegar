<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LedgerEntry extends Model
{
    protected $table = 'farm_ledger';

    protected $guarded = [];

    protected $casts = ['gross' => 'float', 'commission' => 'float', 'refund' => 'float'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    /** @return array{gross: float, commission: float, refunds: float, net: float} what a farm is owed and not yet paid */
    public static function unpaid(int $farmId): array
    {
        $rows = static::where('farm_id', $farmId)->whereNull('payout_id')->get();
        $sum = ['gross' => round($rows->sum('gross'), 2), 'commission' => round($rows->sum('commission'), 2), 'refunds' => round($rows->sum('refund'), 2)];

        return $sum + ['net' => round($sum['gross'] - $sum['commission'] - $sum['refunds'], 2)];
    }
}
