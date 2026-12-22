<?php

namespace App\Livewire\Logistics;

use App\Livewire\Concerns\RolePage;
use App\Models\DeliveryRun;
use App\Models\OrderItem;
use App\Models\Setting;
use App\Services\CrateScanner;
use App\Services\TruckRun;
use App\Support\DeliveryCalendar;
use Livewire\Component;

class Run extends Component
{
    use RolePage;

    public $runId = null;

    public string $code = '';

    public $weight = '';

    public string $grade = 'A';

    public string $receivedBy = '';

    public $celsius = '';

    public function choose(int $id): void
    {
        $this->reset('code', 'weight', 'grade', 'receivedBy', 'celsius', 'message');
        $this->runId = $id;
    }

    public function scan(int $stage, CrateScanner $scanner): void
    {
        $ok = $this->attempt(function () use ($stage, $scanner) {
            $item = $scanner->scan($this->code, $stage, auth()->user(), ['weight_kg' => is_numeric($this->weight) ? (float) $this->weight : null, 'grade' => $this->grade, 'received_by' => $this->receivedBy]);

            return "Saved: {$item->crop->name}, {$item->kg} kg, order {$item->order->number()}.";
        });
        if ($ok) {
            $this->reset('code', 'weight', 'grade'); // the receiver's name stays for the buyer's next crate
        }
    }

    /** Demo mode only: fills in what a camera and scale would give. */
    public function useCode(int $crateId): void
    {
        abort_unless(config('app.demo'), 404);
        $crate = OrderItem::with('order.buyer')->findOrFail($crateId);
        [$this->code, $this->weight, $this->receivedBy] = [$crate->codeText(), $crate->kg, $crate->order->buyer->name];
        $this->message = null;
    }

    public function missing(int $crateId, TruckRun $truck): void
    {
        $crate = OrderItem::findOrFail($crateId);
        $this->attempt(fn () => $truck->markMissing($crate), 'Crate marked as missing. The buyer is refunded.');
    }

    public function depart(TruckRun $truck): void
    {
        $run = DeliveryRun::findOrFail($this->runId);
        $this->attempt(fn () => $truck->depart($run), 'The truck has left Brinchang. Log the temperature on the way.');
    }

    public function logTemperature(TruckRun $truck): void
    {
        $this->validate(['celsius' => 'required|numeric'], [], ['celsius' => 'temperature']);
        $run = DeliveryRun::findOrFail($this->runId);
        if ($this->attempt(fn () => $truck->logTemperature($run, (float) $this->celsius), 'Temperature saved.')) {
            $this->reset('celsius');
        }
    }

    public function render(DeliveryCalendar $calendar)
    {
        $runs = DeliveryRun::whereNotNull('cutoff_at')->whereNull('settled_at')->orderBy('delivery_date')->get()->filter(fn ($r) => $r->orders()->exists())->values();
        $run = $runs->firstWhere('id', $this->runId) ?? $runs->first(fn ($r) => $r->stage() !== 'settle') ?? $runs->last();
        $this->runId = $run?->id;
        $delivery = $calendar->nextOpenDelivery();
        $stage = $run?->stage();
        $waiting = match ($stage) {
            'pack', 'dropoff' => $run->cratesAt(0)->with('farm', 'crop', 'order')->get()->concat($run->cratesAt(1)->with('farm', 'crop', 'order')->get())->sortBy('farm_id'),
            'hub' => $run->cratesAt(2)->with('farm', 'crop', 'order')->get(),
            default => collect(),
        };

        return view('livewire.logistics.run', ['runs' => $runs, 'run' => $run, 'stage' => $stage, 'waiting' => $waiting, 'route' => $run?->route() ?? [],
            'ready' => $stage === 'pack' ? $run->cratesAt(1)->pluck('id')->all() : $waiting->pluck('id')->all(),
            'delivery' => $delivery, 'cutoff' => $calendar->cutoffFor($delivery), 'vanDrop' => Setting::number('van_drop')]);
    }
}
