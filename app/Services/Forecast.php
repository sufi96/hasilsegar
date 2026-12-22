<?php

namespace App\Services;

use App\Models\Crop;
use App\Models\DemandHistory;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Simple forecast: confirmed subscriptions plus the average of recent one-off orders. No AI. */
class Forecast
{
    private ?Collection $subscriptions = null;

    private array $history = [];

    /** @param int|null|false $farmId a farm that was chosen, null for "best available", false for all */
    public function subscribedKg(int $cropId, CarbonImmutable $day, int|null|false $farmId = false): int
    {
        $this->subscriptions ??= Subscription::with('package.items')->where('active', true)->get();

        return (int) $this->subscriptions
            ->filter(fn ($s) => in_array($day->dayOfWeek, $s->days, true) && ($farmId === false || $s->preferred_farm_id === $farmId))
            ->sum(fn ($s) => $s->package ? $s->package->items->where('crop_id', $cropId)->sum('kg') : ($s->crop_id === $cropId ? $s->kg : 0));
    }

    public function averageKg(int $cropId): float
    {
        return (float) $this->recent($cropId)->take(14)->avg();
    }

    /** Last 7 records against the 7 before them, in percent. */
    public function trend(int $cropId): int
    {
        $kg = $this->recent($cropId);
        $before = $kg->slice(7, 7)->sum();

        return $kg->count() < 14 || ! $before ? 0 : (int) round(($kg->take(7)->sum() - $before) / $before * 100);
    }

    /** @return array{low: float, high: float, mid: float, ref: float, trend: int} */
    public function suggestedPrice(Crop $crop): array
    {
        $ref = (float) $crop->ref_price;
        $trend = $this->trend($crop->id);

        return ['ref' => $ref, 'trend' => $trend, 'low' => round($ref * 0.95, 2), 'high' => round($ref * 1.05, 2),
            'mid' => round($ref * ($trend > 10 ? 1.03 : ($trend < -10 ? 0.97 : 1)), 2)];
    }

    private function recent(int $cropId): Collection
    {
        return $this->history[$cropId] ??= DemandHistory::where('crop_id', $cropId)->orderByDesc('date')->limit(28)->pluck('kg');
    }
}
