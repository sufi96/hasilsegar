<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\ActivityLog;
use App\Models\Crop;
use App\Models\DeliveryRun;
use App\Models\DemandHistory;
use App\Models\Farm;
use App\Models\LedgerEntry;
use App\Models\Payout;
use App\Models\Setting;
use App\Support\BusinessClock;
use Illuminate\Support\Facades\DB;

class Settlement
{
    public function __construct(private BusinessClock $clock, private Notifier $notifier) {}

    /** Completes a delivered run: invoices, farm earnings, results and, after Saturday, weekly payouts. */
    public function run(DeliveryRun $run): void
    {
        DB::transaction(function () use ($run) {
            $run = DeliveryRun::lockForUpdate()->findOrFail($run->id);
            if ($run->settled_at || $run->stage() !== 'settle') {
                return;
            }

            $orders = $run->orders()->with('buyer', 'crates.scans')->lockForUpdate()->get();
            $commission = $fees = $onTime = $hours = 0;
            foreach ($orders as $order) {
                $order->update(['status' => OrderStatus::Completed, 'invoice_no' => 'INV-'.(1000 + $order->id)]);
                $order->buyer->increment('past_deliveries');
                $commission += round($order->goods * $order->buyer_rate / 100, 2);
                $fees += $order->fee;
                foreach ($order->crates as $crate) {
                    LedgerEntry::create(['farm_id' => $crate->farm_id, 'order_item_id' => $crate->id, 'type' => 'sale',
                        'gross' => $crate->value(), 'commission' => round($crate->value() * $order->base_rate / 100, 2)]);
                }
                $packed = $order->crates->map(fn ($c) => $c->scans->firstWhere('stage', 1)->scanned_at)->min();
                $taken = $packed->diffInMinutes($order->delivered_at) / 60;
                $hours += $taken;
                $onTime += $taken <= 24 ? 1 : 0;
            }

            $count = $orders->count();
            $drops = $orders->where('pickup', 'door')->count();
            $vans = $drops * Setting::number('van_drop');
            $gateway = round($orders->sum('total') * Setting::number('pay_fee_pct') / 100, 2);
            $temps = $run->temperatures;
            $run->update(['settled_at' => $this->clock->now(), 'summary' => [
                'orders' => $count, 'kg' => $orders->flatMap->crates->sum('kg'), 'gmv' => round($orders->sum('goods'), 2),
                'farms' => round($orders->flatMap->crates->sum(fn ($c) => $c->value() - round($c->value() * $orders->firstWhere('id', $c->order_id)->base_rate / 100, 2)), 2),
                'discount' => round($orders->sum('discount'), 2), 'commission' => round($commission, 2), 'fees' => round($fees, 2),
                'truck' => $run->truck_cost, 'vans' => $vans, 'drops' => $drops, 'gateway' => $gateway,
                'net' => round($commission + $fees - $run->truck_cost - $vans - $gateway, 2),
                'load' => $run->truck_cap ? round($count / $run->truck_cap, 4) : 0,
                'on_time' => $onTime, 'avg_hours' => $count ? round($hours / $count, 1) : 0,
                'readings' => $temps->count(), 'readings_ok' => $temps->filter->inRange()->count(),
            ]]);

            foreach (Crop::pluck('id') as $cropId) {
                DemandHistory::updateOrCreate(['crop_id' => $cropId, 'date' => $run->delivery_date->toDateString()],
                    ['kg' => $orders->where('source', 'one-off')->flatMap->crates->where('crop_id', $cropId)->sum('kg')]);
            }
            ActivityLog::write('System', "Settled {$run->delivery_date->format('D j M')}: {$count} orders, invoices issued.");

            if ($run->delivery_date->isSaturday()) {
                $this->payFarms();
            }
        });
    }

    private function payFarms(): void
    {
        foreach (Farm::orderBy('id')->lockForUpdate()->get() as $farm) {
            $due = LedgerEntry::unpaid($farm->id);
            if ($due['net'] <= 0) {
                continue; // nothing to pay; refunds larger than sales wait for next week
            }
            $payout = Payout::create(['farm_id' => $farm->id, 'paid_on' => $this->clock->now()->toDateString()] + $due);
            LedgerEntry::where('farm_id', $farm->id)->whereNull('payout_id')->update(['payout_id' => $payout->id]);
            $this->notifier->send($farm->user_id, 'Your weekly payout of RM'.number_format($due['net'], 2).' is sent.');
            ActivityLog::write('System', "Weekly payout to {$farm->name}: RM".number_format($due['net'], 2).'.');
        }
    }
}
