<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\DeliveryRun;
use App\Models\Order;
use App\Models\User;
use App\Support\BusinessClock;
use App\Support\DeliveryCalendar;
use Carbon\CarbonImmutable;

/** Runs every cut-off and settlement that is due. The scheduler calls it each minute. */
class CycleTick
{
    public function __construct(private BusinessClock $clock, private DeliveryCalendar $calendar, private CutoffRunner $cutoff, private Settlement $settlement) {}

    public function run(): void
    {
        $now = $this->clock->now();

        // The next days, plus any older day that still has placed orders (the computer was off at cut-off).
        $days = Order::where('status', OrderStatus::Placed)->distinct()->pluck('delivery_date')->map(fn ($d) => CarbonImmutable::parse($d)->toDateString());
        for ($i = 0; $i <= 2; $i++) {
            $day = $now->startOfDay()->addDays($i);
            if ($this->calendar->isDeliveryDay($day)) {
                $days->push($day->toDateString());
            }
        }
        $started = User::oldest()->value('created_at');
        foreach ($days->unique()->sort() as $date) {
            $day = CarbonImmutable::parse($date, BusinessClock::TIMEZONE);
            $closed = DeliveryRun::whereDate('delivery_date', $date)->whereNotNull('cutoff_at')->exists();
            $waiting = Order::whereDate('delivery_date', $date)->where('status', OrderStatus::Placed)->exists();
            $cutoff = $this->calendar->cutoffFor($day);
            // A cut-off from before the system started has nothing to close.
            if ($now->gte($cutoff) && ($waiting || (! $closed && $started && $cutoff->gte($started)))) {
                $this->cutoff->run($day);
            }
        }

        foreach (DeliveryRun::whereNotNull('cutoff_at')->whereNull('settled_at')->orderBy('delivery_date')->get() as $run) {
            if ($now->gte($this->calendar->settlementFor($run->delivery_date))) {
                $this->settlement->run($run);
            }
        }
    }
}
