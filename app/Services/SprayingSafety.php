<?php

namespace App\Services;

use App\Models\FarmRecord;
use Carbon\CarbonImmutable;

class SprayingSafety
{
    /** The first safe harvest day if the crop cannot be harvested on $harvest, otherwise null. */
    public function blockedUntil(int $farmId, int $cropId, CarbonImmutable $harvest): ?CarbonImmutable
    {
        $day = $harvest->toDateString();

        return FarmRecord::where(['farm_id' => $farmId, 'crop_id' => $cropId, 'type' => 'racun'])
            ->where('safety_days', '>', 0)->whereDate('date', '<=', $day)->get()
            ->map(fn ($r) => CarbonImmutable::parse($r->date->toDateString())->addDays($r->safety_days))
            ->filter(fn ($safe) => $day < $safe->toDateString())
            ->sort()->last();
    }
}
