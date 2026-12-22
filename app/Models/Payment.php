<?php

namespace App\Models;

use App\Support\BusinessClock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Simulated payments. A real gateway such as Billplz would replace record(). */
class Payment extends Model
{
    protected $guarded = [];

    protected $casts = ['amount' => 'float', 'paid_at' => 'immutable_datetime'];

    public static function record(Order $order, string $type, float $amount, ?string $note = null): void
    {
        if ($amount > 0) {
            static::create(['order_id' => $order->id, 'type' => $type, 'method' => $order->pay_method, 'amount' => $amount,
                'reference' => 'SIM-'.Str::upper(Str::random(10)), 'note' => $note, 'paid_at' => app(BusinessClock::class)->now()]);
        }
    }
}
