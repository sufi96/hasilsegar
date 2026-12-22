<?php

namespace App\Support;

use App\Enums\Role;

/** Every page of each role. "component" is the Livewire page. */
class Menu
{
    /** @return array<string, array{label: string, icon: string, component: string, short: string}> keyed by page; '' is the home page */
    public static function for(Role $role): array
    {
        $page = fn (string $label, string $icon, string $component, ?string $short = null) => compact('label', 'icon', 'component') + ['short' => $short ?? $label];

        return match ($role) {
            Role::Farm => [
                '' => $page('Today', 'clipboard-text', 'farm.today'),
                'listings' => $page('Produce', 'carrot', 'farm.listings'),
                'records' => $page('Records', 'notebook', 'farm.records'),
                'outlook' => $page('Demand', 'chart-line-up', 'farm.outlook'),
                'payouts' => $page('Payouts', 'wallet', 'farm.payouts'),
            ],
            Role::Buyer => [
                '' => $page('Shop', 'storefront', 'buyer.shop'),
                'cart' => $page('Cart', 'basket', 'buyer.cart'),
                'orders' => $page('My orders', 'package', 'buyer.orders'),
                'subscriptions' => $page('Subscriptions', 'repeat', 'buyer.subscriptions', short: 'Subscribe'),
            ],
            Role::Logistics => [
                '' => $page('Today\'s run', 'truck', 'logistics.run'),
            ],
            Role::Admin => [
                '' => $page('Overview', 'chart-bar', 'admin.overview'),
                'forecast' => $page('Forecast', 'chart-line-up', 'admin.forecast'),
                'people' => $page('Farms & buyers', 'users-three', 'admin.people'),
                'support' => $page('Support', 'headset', 'admin.support'),
                'settings' => $page('Settings', 'gear', 'admin.settings'),
                'activity' => $page('Activity', 'clock-counter-clockwise', 'admin.activity'),
            ] + (config('app.demo') ? ['demo' => $page('Demo control', 'fast-forward', 'admin.demo')] : []),
        };
    }
}
