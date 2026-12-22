<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\CarbonImmutable;

/** The one place the app asks "what time is it?". In demo mode the admin can move it forward. */
class BusinessClock
{
    public const TIMEZONE = 'Asia/Kuala_Lumpur';

    private const OFFSET = 'clock_offset';

    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE)->addSeconds($this->offset());
    }

    /** Moves the demo clock forward. It never goes back, so records stay in time order. */
    public function jumpTo(CarbonImmutable $time): void
    {
        if (! config('app.demo')) {
            throw new \LogicException('The clock can only be moved in demo mode.');
        }

        $ahead = (int) ceil($this->now()->diffInSeconds($time, false));
        if ($ahead > 0) {
            Setting::updateOrCreate(['key' => self::OFFSET], ['value' => $this->offset() + $ahead]);
        }
    }

    public function isMoved(): bool
    {
        return $this->offset() > 0;
    }

    private function offset(): int
    {
        return config('app.demo') ? (int) Setting::where('key', self::OFFSET)->value('value') : 0;
    }
}
