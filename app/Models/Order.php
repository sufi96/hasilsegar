<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const PAY_METHODS = ['fpx' => 'FPX online banking', 'duitnow' => 'DuitNow QR', 'card' => 'Debit or credit card'];

    protected $guarded = [];

    protected $casts = ['status' => OrderStatus::class, 'delivery_date' => 'immutable_date', 'placed_at' => 'immutable_datetime', 'delivered_at' => 'immutable_datetime',
        'goods' => 'float', 'discount' => 'float', 'fee' => 'float', 'total' => 'float', 'base_rate' => 'float', 'buyer_rate' => 'float'];

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Buyer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Crates still in the order, without any that were removed. */
    public function crates(): HasMany
    {
        return $this->items()->whereNull('removed_reason');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function number(): string
    {
        return 'HS-'.(1000 + $this->id);
    }

    /** What the buyer really paid for goods of this value, after the loyalty saving. */
    public function paidFor(float $value): float
    {
        return round($value * (1 - ($this->base_rate - $this->buyer_rate) / 100), 2);
    }
}
