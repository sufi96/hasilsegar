<?php

namespace Tests\Feature;

use App\Support\DeliveryCalendar;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DeliveryCalendarTest extends TestCase
{
    public static function openDeliveries(): array
    {
        return [
            'one minute before cut-off' => ['2026-12-06 21:59:00', '2026-12-08'],
            'exactly at cut-off' => ['2026-12-06 22:00:00', '2026-12-10'],
            'late Tuesday, Thursday already closed' => ['2026-12-08 23:00:00', '2026-12-12'],
            'over the weekend' => ['2026-12-11 09:00:00', '2026-12-15'],
        ];
    }

    #[DataProvider('openDeliveries')]
    public function test_next_open_delivery(string $now, string $expected): void
    {
        $this->travelTo(CarbonImmutable::parse($now, 'Asia/Kuala_Lumpur'));

        $this->assertSame($expected, app(DeliveryCalendar::class)->nextOpenDelivery()->toDateString());
    }

    public function test_cutoff_is_ten_pm_two_days_before(): void
    {
        $cutoff = app(DeliveryCalendar::class)->cutoffFor(CarbonImmutable::parse('2026-12-08'));

        $this->assertSame('2026-12-06 22:00:00', $cutoff->toDateTimeString());
        $this->assertSame('Asia/Kuala_Lumpur', $cutoff->timezoneName);
    }
}
