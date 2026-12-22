<?php

namespace App\Livewire\Admin;

use App\Enums\OrderStatus;
use App\Livewire\Concerns\RolePage;
use App\Models\ChatMessage;
use App\Models\Complaint;
use App\Models\DeliveryRun;
use App\Models\Farm;
use App\Models\Order;
use App\Services\FarmStats;
use App\Support\DeliveryCalendar;
use Livewire\Component;

class Overview extends Component
{
    use RolePage;

    public function render(DeliveryCalendar $calendar, FarmStats $stats)
    {
        $delivery = $calendar->nextOpenDelivery();
        $open = Order::where('status', OrderStatus::Placed)->whereDate('delivery_date', $delivery)->get();
        $settled = DeliveryRun::whereNotNull('settled_at')->orderBy('delivery_date')->get();
        $last = $settled->last(fn ($r) => $r->summary['orders'] > 0);
        $orders = $settled->sum(fn ($r) => $r->summary['orders']);
        $readings = $settled->sum(fn ($r) => $r->summary['readings']);
        $refunded = Order::where('status', OrderStatus::Completed)->whereHas('items.complaint', fn ($q) => $q->where('status', 'refunded'))->count();
        $farms = Farm::whereNotNull('verified_at')->get();
        $complete = $farms->isEmpty() ? 0 : $farms->filter(fn ($f) => $stats->records($f) >= 75)->count() / $farms->count() * 100;

        $kpis = $last ? [
            ['Delivered within 24 hours of harvest', $settled->sum(fn ($r) => $r->summary['on_time']) / $orders * 100, 'at least 95%', fn ($v) => $v >= 95],
            ['Orders refunded', $refunded / $orders * 100, 'under 3%', fn ($v) => $v < 3],
            ['Truck load, last delivery', $last->summary['load'] * 100, 'at least 70%', fn ($v) => $v >= 70],
            ['Farms with complete records', $complete, 'at least 90%', fn ($v) => $v >= 90],
            ['Truck readings within 2–8 °C', $readings ? $settled->sum(fn ($r) => $r->summary['readings_ok']) / $readings * 100 : null, '100%', fn ($v) => $v >= 100],
        ] : [];

        return view('livewire.admin.overview', ['delivery' => $delivery, 'cutoff' => $calendar->cutoffFor($delivery), 'openOrders' => $open->count(), 'openGoods' => $open->sum('goods'),
            'complaints' => Complaint::where('status', 'open')->count(), 'unread' => ChatMessage::where('from_admin', false)->whereNull('read_at')->count(),
            'waitingFarms' => Farm::whereNull('verified_at')->count(), 'running' => DeliveryRun::whereNotNull('cutoff_at')->whereNull('settled_at')->orderBy('delivery_date')->get(),
            'last' => $last, 'kpis' => $kpis, 'allOrders' => $orders, 'allGmv' => $settled->sum(fn ($r) => $r->summary['gmv'])]);
    }
}
