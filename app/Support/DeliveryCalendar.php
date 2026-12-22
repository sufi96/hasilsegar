<?php

namespace App\Support;

use Carbon\CarbonImmutable;

class DeliveryCalendar
{
    /** Tuesday, Thursday and Saturday at launch. */
    public const DAYS = [2, 4, 6];

    public const DAY_NAMES = [2 => 'Tue', 4 => 'Thu', 6 => 'Sat'];

    public const CUTOFF_HOUR = 22;

    public const REPORT_HOURS = 24;

    public function __construct(private BusinessClock $clock) {}

    public function cutoffFor(CarbonImmutable $delivery): CarbonImmutable
    {
        return $this->at($delivery, -2, self::CUTOFF_HOUR);
    }

    public function harvestDay(CarbonImmutable $delivery): CarbonImmutable
    {
        return $this->at($delivery, -1, 0);
    }

    /** The day after delivery, once the last buyer's 24 hours to report a problem have passed. */
    public function settlementFor(CarbonImmutable $delivery): CarbonImmutable
    {
        return $this->at($delivery, 1, 14);
    }

    public function isDeliveryDay(CarbonImmutable $day): bool
    {
        return in_array($day->dayOfWeek, self::DAYS, true);
    }

    /** First delivery day whose cut-off is still ahead. At exactly 22:00 the day is closed. */
    public function nextOpenDelivery(): CarbonImmutable
    {
        $now = $this->clock->now();
        $day = $now->startOfDay();

        while (! $this->isDeliveryDay($day) || $now->gte($this->cutoffFor($day))) {
            $day = $day->addDay();
        }

        return $day;
    }

    /** @return list<CarbonImmutable> the next delivery days still open for orders */
    public function upcoming(int $count): array
    {
        $day = $this->nextOpenDelivery();
        $days = [$day];
        while (count($days) < $count) {
            $day = $day->addDay();
            if ($this->isDeliveryDay($day)) {
                $days[] = $day;
            }
        }

        return $days;
    }

    private function at(CarbonImmutable $delivery, int $days, int $hour): CarbonImmutable
    {
        return CarbonImmutable::parse($delivery->toDateString(), BusinessClock::TIMEZONE)->addDays($days)->setTime($hour, 0);
    }
}
