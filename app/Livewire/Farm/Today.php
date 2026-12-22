<?php

namespace App\Livewire\Farm;

use App\Enums\OrderStatus;
use App\Livewire\Concerns\RolePage;
use App\Models\DeliveryRun;
use App\Models\Farm;
use App\Models\LedgerEntry;
use App\Models\OrderItem;
use App\Services\CrateScanner;
use App\Services\FarmStats;
use App\Services\Forecast;
use App\Support\DeliveryCalendar;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Today extends Component
{
    use RolePage;

    public string $code = '';

    #[Locked]
    public ?int $labelsFor = null;

    public function showLabels(int $runId): void
    {
        $this->labelsFor = $runId;
    }

    public function closeLabels(): void
    {
        $this->labelsFor = null;
    }

    private function labels(Farm $farm): array
    {
        $run = DeliveryRun::findOrFail($this->labelsFor);
        $writer = new Writer(new ImageRenderer(new RendererStyle(400, 1), new SvgImageBackEnd));
        $crates = OrderItem::with('order.buyer', 'crop')->where('farm_id', $farm->id)->whereNotNull('code')->whereNull('removed_reason')
            ->whereIn('order_id', $run->orders()->select('id'))->orderBy('crop_id')->get();

        return ['run' => $run, 'labels' => $crates->map(fn ($crate) => ['crate' => $crate,
            'qr' => preg_replace('/<\?xml.*?\?>/', '', $writer->writeString(route('trace', $crate->code)))])];
    }

    public function scan(CrateScanner $scanner): void
    {
        $ok = $this->attempt(function () use ($scanner) {
            $item = $scanner->scan($this->code, 1, auth()->user());

            return "Packed: {$item->kg} kg {$item->crop->name} for {$item->order->buyer->name}.";
        });
        if ($ok) {
            $this->code = '';
        }
    }

    public function render(DeliveryCalendar $calendar, FarmStats $stats, Forecast $forecast)
    {
        $farm = auth()->user()->farm;
        $delivery = $calendar->nextOpenDelivery();
        $runs = DeliveryRun::whereNotNull('cutoff_at')->whereNull('departed_at')->whereNull('settled_at')->orderBy('delivery_date')->get()
            ->map(fn ($run) => ['run' => $run, 'harvest' => $calendar->harvestDay($run->delivery_date),
                'crates' => OrderItem::with('order.buyer', 'crop', 'scans')->where('farm_id', $farm->id)->whereNotNull('code')->whereNull('removed_reason')
                    ->whereIn('order_id', $run->orders()->select('id'))->orderBy('crop_id')->get()])
            ->filter(fn ($r) => $r['crates']->isNotEmpty());

        $ordered = OrderItem::with('crop')->where('farm_id', $farm->id)
            ->whereHas('order', fn ($q) => $q->where('status', OrderStatus::Placed)->whereDate('delivery_date', $delivery))->get()->groupBy('crop_id');
        $soFar = $farm->listings()->with('crop')->get()->unique('crop_id')->map(fn ($l) => ['crop' => $l->crop,
            'ordered' => (int) $ordered->get($l->crop_id)?->sum('kg'), 'subscribed' => $forecast->subscribedKg($l->crop_id, $delivery, $farm->id)])
            ->filter(fn ($r) => $r['ordered'] + $r['subscribed'] > 0);

        return view('livewire.farm.today', ['sheet' => $this->labelsFor ? $this->labels($farm) : null, 'farm' => $farm, 'delivery' => $delivery, 'cutoff' => $calendar->cutoffFor($delivery), 'runs' => $runs, 'soFar' => $soFar,
            'due' => LedgerEntry::unpaid($farm->id)['net'], 'rating' => $stats->rating($farm), 'records' => $stats->records($farm)]);
    }
}
