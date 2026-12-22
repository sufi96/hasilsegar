<?php

namespace App\Services;

use App\Models\Buyer;
use App\Models\Setting;
use App\Support\BusinessClock;

class Pricing
{
    public function __construct(private BusinessClock $clock) {}

    public function monthsSubscribed(Buyer $buyer): int
    {
        return $buyer->subscribed_since ? max(0, (int) $buyer->subscribed_since->diffInMonths($this->clock->now()->startOfDay())) : 0;
    }

    /** 20%, then 18% and 16% for buyers with an active subscription for 12 and 24 months. */
    public function commissionRate(Buyer $buyer): float
    {
        if (! $buyer->subscriptions()->where('active', true)->exists()) {
            return Setting::number('commission');
        }

        return Setting::number(match (true) {
            $this->monthsSubscribed($buyer) >= 24 => 'loyal_24',
            $this->monthsSubscribed($buyer) >= 12 => 'loyal_12',
            default => 'commission',
        });
    }

    /** @return array{base_rate: float, buyer_rate: float, goods: float, discount: float, fee: float, total: float} */
    public function quote(Buyer $buyer, float $goods, string $source, string $pickup): array
    {
        $base = Setting::number('commission');
        $rate = min($base, $this->commissionRate($buyer));
        $fee = Setting::number($pickup === 'hub' ? 'fee_hub' : ($source === 'sub' ? 'fee_sub' : 'fee_door'));

        return ['base_rate' => $base, 'buyer_rate' => $rate] + self::totals($goods, $base, $rate, $fee);
    }

    public static function totals(float $goods, float $base, float $rate, float $fee): array
    {
        $goods = round($goods, 2);
        $discount = round($goods * ($base - $rate) / 100, 2);

        return ['goods' => $goods, 'discount' => $discount, 'fee' => $fee, 'total' => round($goods - $discount + $fee, 2)];
    }
}
