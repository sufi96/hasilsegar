<?php

namespace Database\Seeders;

use App\Models\Crop;
use App\Models\Package;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/** What every installation needs: business settings, crops and packages. No accounts. */
class BaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Setting::DEFAULTS as $key => $value) {
            Setting::create(compact('key', 'value'));
        }

        $crops = [];
        foreach ([
            ['kobis', 'Kobis', 'Cabbage', 2.80, '🥬'], ['tomato', 'Tomato', 'Tomato', 3.60, '🍅'],
            ['salad', 'Salad', 'Lettuce', 6.00, '🥗'], ['brokoli', 'Brokoli', 'Broccoli', 9.00, '🥦'],
            ['capsicum', 'Lada Benggala', 'Capsicum', 8.00, '🫑'], ['lobak', 'Lobak Merah', 'Carrot', 3.30, '🥕'],
        ] as [$slug, $name, $en, $ref, $emoji]) {
            $crops[$slug] = Crop::create(['slug' => $slug, 'name' => $name, 'name_en' => $en, 'ref_price' => $ref, 'emoji' => $emoji])->id;
        }

        foreach ([
            ['A', 'Package A (Mini)', 'Everyday mix for a small stall or grocer', ['kobis' => 15, 'tomato' => 10, 'lobak' => 10, 'salad' => 5, 'brokoli' => 2]],
            ['B', 'Package B', 'Bigger volume and wider variety', ['kobis' => 25, 'tomato' => 15, 'lobak' => 15, 'salad' => 10, 'brokoli' => 6, 'capsicum' => 5]],
        ] as [$code, $name, $description, $items]) {
            $package = Package::create(compact('code', 'name', 'description'));
            foreach ($items as $slug => $kg) {
                $package->items()->create(['crop_id' => $crops[$slug], 'kg' => $kg]);
            }
        }
    }
}
