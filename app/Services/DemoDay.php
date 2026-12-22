<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\DeliveryRun;
use App\Models\Listing;
use App\Models\OrderItem;
use App\Models\User;
use App\Support\BusinessClock;
use App\Support\DeliveryCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Demo mode only: jumps to the next event and does any scans still open, using the same code as real use. */
class DemoDay
{
    public function __construct(private BusinessClock $clock, private DeliveryCalendar $calendar, private CycleTick $tick,
        private CrateScanner $scanner, private TruckRun $truck) {}

    /** @return array{label: string, at: CarbonImmutable, stage: string, run: ?DeliveryRun} the earliest thing that happens next */
    public function next(): array
    {
        $delivery = $this->calendar->nextOpenDelivery();
        $events = [['label' => "Cut-off for {$delivery->format('D j M')}", 'at' => $this->calendar->cutoffFor($delivery), 'stage' => 'cutoff', 'run' => null]];

        foreach (DeliveryRun::whereNotNull('cutoff_at')->whereNull('settled_at')->get() as $run) {
            $day = $this->calendar->harvestDay($run->delivery_date)->addDay();
            $stage = $run->stage();
            [$label, $at] = match ($stage) {
                'pack' => ['Farms harvest, pack and scan', $day->subDay()->setTime(16, 0)],
                'dropoff' => ['Brinchang scans, weighs and grades', $day->setTime(3, 15)],
                'depart' => ['Chilled truck leaves Brinchang', $day->setTime(4, 0)],
                'hub' => ['Shah Alam hub scans crates in', $day->setTime(8, 10)],
                'deliver' => ['Vans deliver to buyers', $day->setTime(9, 30)],
                default => ['Invoices, results and payouts', $this->calendar->settlementFor($run->delivery_date)],
            };
            $events[] = ['label' => "{$label} ({$run->delivery_date->format('D j M')})", 'at' => $at, 'stage' => $stage, 'run' => $run];
        }
        usort($events, fn ($a, $b) => $a['at'] <=> $b['at']);

        return $events[0];
    }

    /** Moves only the clock, so the step can be done by hand as each role. */
    public function moveClock(): string
    {
        abort_unless(config('app.demo'), 404);
        $event = $this->next();
        if (in_array($event['stage'], ['cutoff', 'settle'], true)) {
            return $this->advance();
        }
        $this->clock->jumpTo($event['at']);

        return $event['label'];
    }

    public function advance(): string
    {
        abort_unless(config('app.demo'), 404);

        return DB::transaction(function () {
            $event = $this->next();
            $this->clock->jumpTo($event['at']);
            $run = $event['run'];
            match ($event['stage']) {
                'pack' => $this->scanAll($run, 0),
                'dropoff' => $this->scanAll($run, 1),
                'depart' => $this->depart($run),
                'hub' => $this->scanAll($run, 2),
                'deliver' => $this->deliver($run),
                default => $this->tick->run(),
            };
            if ($event['stage'] === 'settle') {
                // Fields keep growing: top up stock like the prototype does.
                Listing::query()->update(['ready_kg' => DB::raw('least(greatest(base_kg, ready_kg), ready_kg + round(base_kg * 0.4))')]);
            }

            return $event['label'];
        });
    }

    private function scanAll(DeliveryRun $run, int $done): void
    {
        $logistics = User::where('role', Role::Logistics)->firstOrFail();
        foreach ($run->cratesAt($done)->with('farm.user')->get() as $i => $crate) {
            $this->scan($crate, $done + 1, $done === 0 ? $crate->farm->user : $logistics, ['weight_kg' => round($crate->kg * (1 + (($i % 3) - 1) * 0.01), 2), 'grade' => 'A']);
        }
    }

    private function depart(DeliveryRun $run): void
    {
        $this->truck->depart($run);
        foreach ([3.6, 4.4, 4.9] as $celsius) {
            $this->truck->logTemperature($run->refresh(), $celsius);
        }
    }

    private function deliver(DeliveryRun $run): void
    {
        $logistics = User::where('role', Role::Logistics)->firstOrFail();
        foreach ($run->route() as $stop) {
            $crates = $stop['order']->crates->filter(fn ($c) => $c->scans->count() === 3);
            if ($crates->isNotEmpty()) {
                $this->clock->jumpTo($stop['eta']);
                $crates->each(fn ($c) => $this->scan($c, 4, $logistics, ['received_by' => $stop['order']->buyer->name]));
            }
        }
    }

    private function scan(OrderItem $crate, int $stage, User $user, array $details): void
    {
        $this->scanner->scan($crate->code, $stage, $user, $details);
    }
}
