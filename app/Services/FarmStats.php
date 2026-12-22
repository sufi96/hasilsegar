<?php

namespace App\Services;

use App\Models\Farm;
use App\Models\Order;
use App\Support\BusinessClock;

class FarmStats
{
    public function __construct(private BusinessClock $clock) {}

    /** Record completeness: planting dates 50, a record in the last 14 days 25, safety days on every spraying 25. */
    public function records(Farm $farm): int
    {
        $crops = $farm->listings()->distinct()->pluck('crop_id');
        $planted = $farm->records()->where('type', 'tanam')->whereIn('crop_id', $crops)->distinct()->count('crop_id');
        $recent = $farm->records()->whereDate('date', '>=', $this->clock->now()->subDays(14)->toDateString())->exists();
        $gaps = $farm->records()->where('type', 'racun')->where('safety_days', 0)->exists();

        return (int) round(($crops->isEmpty() ? 0 : $planted / $crops->count() * 50) + ($recent ? 25 : 0) + ($gaps ? 0 : 25));
    }

    public function rating(Farm $farm): ?float
    {
        $average = Order::whereNotNull('stars')->whereHas('crates', fn ($q) => $q->where('farm_id', $farm->id))->avg('stars');

        return $average === null ? null : round((float) $average, 1);
    }
}
