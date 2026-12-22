<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryRun extends Model
{
    protected $guarded = [];

    protected $casts = ['delivery_date' => 'immutable_date', 'cutoff_at' => 'immutable_datetime', 'departed_at' => 'immutable_datetime',
        'settled_at' => 'immutable_datetime', 'summary' => 'array', 'truck_cost' => 'float'];

    public function temperatures(): HasMany
    {
        return $this->hasMany(TemperatureReading::class)->orderBy('read_at');
    }

    public function orders(): Builder
    {
        return Order::whereDate('delivery_date', $this->delivery_date)
            ->whereNotIn('status', [OrderStatus::Placed, OrderStatus::Cancelled]);
    }

    /** Crates of this run whose latest scan is the given stage (0 = not scanned yet). */
    public function cratesAt(int $stage): Builder
    {
        return OrderItem::whereNull('removed_reason')->whereNotNull('code')
            ->whereIn('order_id', $this->orders()->select('id'))
            ->has('scans', '=', $stage);
    }

    /** What has to happen next: pack, dropoff, depart, hub, deliver, settle or done. */
    public function stage(): string
    {
        return match (true) {
            $this->settled_at !== null => 'done',
            $this->cratesAt(0)->exists() => 'pack',
            $this->cratesAt(1)->exists() => 'dropoff',
            $this->departed_at === null && $this->orders()->exists() => 'depart',
            $this->cratesAt(2)->exists() => 'hub',
            $this->cratesAt(3)->exists() => 'deliver',
            default => 'settle',
        };
    }

    /** Van drops grouped by area, first at 9:45 then every 20 minutes. Hub collection opens at 9:30. */
    public function route(): array
    {
        $orders = $this->orders()->with('buyer.user', 'crates.crop', 'crates.farm', 'crates.scans')->get();
        $doors = $orders->where('pickup', 'door')->sortBy(fn ($o) => [$o->buyer->area, $o->id])->values();
        $start = $this->delivery_date->setTime(9, 45);

        return $orders->where('pickup', 'hub')->values()->map(fn ($o) => ['order' => $o, 'eta' => $this->delivery_date->setTime(9, 30)])
            ->concat($doors->map(fn ($o, $i) => ['order' => $o, 'eta' => $start->addMinutes(20 * $i)]))->all();
    }
}
