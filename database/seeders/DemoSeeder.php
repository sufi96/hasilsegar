<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Buyer;
use App\Models\ChatMessage;
use App\Models\Crop;
use App\Models\DemandHistory;
use App\Models\Farm;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Cart;
use App\Services\Checkout;
use App\Services\Pricing;
use App\Support\BusinessClock;
use App\Support\DeliveryCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/** Made-up demo data, the same as the clickable prototype. Every demo password is "password". */
class DemoSeeder extends Seeder
{
    /** "Today" in the prototype's data. Dates are shifted so this becomes the loading day. */
    private const PROTOTYPE_TODAY = '2026-12-06';

    private string $password;

    public function run(): void
    {
        $this->password = Hash::make('password');
        $today = app(BusinessClock::class)->now()->startOfDay();
        $shift = (int) CarbonImmutable::parse(self::PROTOTYPE_TODAY, BusinessClock::TIMEZONE)->diffInDays($today);

        $this->call(BaseSeeder::class);
        $crops = Crop::pluck('id', 'slug')->all();
        $packages = Package::pluck('id', 'code')->all();
        $farms = $this->farms($today);
        $buyers = $this->buyers($today);

        foreach ([
            ['F1', 'kobis', 320, 2.70, 10], ['F1', 'brokoli', 90, 8.80, 2],
            ['F2', 'kobis', 260, 2.75, 10], ['F2', 'lobak', 200, 3.20, 5],
            ['F3', 'tomato', 180, 3.50, 5], ['F3', 'capsicum', 70, 7.80, 3],
            ['F4', 'salad', 140, 5.90, 3], ['F4', 'tomato', 120, 3.60, 5],
            ['F5', 'tomato', 150, 3.30, 10], ['F5', 'lobak', 130, 3.15, 10],
            ['F6', 'salad', 80, 5.70, 3],
        ] as [$farm, $crop, $kg, $price, $moq]) {
            $farms[$farm]->listings()->create(['crop_id' => $crops[$crop], 'ready_kg' => $kg, 'base_kg' => $kg, 'price' => $price, 'moq' => $moq]);
        }

        foreach ([
            ['F1', '2026-09-20', 'tanam', 'kobis', 'Plot A, 2,000 seedlings'],
            ['F1', '2026-09-28', 'tanam', 'brokoli', 'Plot B'],
            ['F1', '2026-11-10', 'baja', 'kobis', 'NPK 15-15-15'],
            ['F1', '2026-11-18', 'racun', 'kobis', 'Insecticide X (mock)', 7],
            ['F2', '2026-09-15', 'tanam', 'kobis', 'Plot 1'],
            ['F2', '2026-09-25', 'tanam', 'lobak', 'Plot 2'],
            ['F2', '2026-11-20', 'racun', 'lobak', 'Fungicide A (mock)', 7],
            ['F3', '2026-09-01', 'tanam', 'tomato', 'Rain shelter 1'],
            ['F3', '2026-10-01', 'tanam', 'capsicum', 'Rain shelter 2'],
            ['F4', '2026-10-10', 'tanam', 'salad', 'Hydroponic rack 1-4'],
            ['F4', '2026-09-12', 'tanam', 'tomato', 'Rain shelter A'],
            ['F4', '2026-11-25', 'baja', 'salad', 'Nutrient AB mix'],
            ['F4', '2026-11-22', 'racun', 'tomato', 'Fungicide A (mock)', 7],
            ['F5', '2026-09-05', 'tanam', 'tomato', 'Plot East'],
            ['F5', '2026-09-05', 'tanam', 'lobak', 'Plot West'],
            ['F5', '2026-12-04', 'racun', 'tomato', 'Fungicide B (mock): heavy rain, blight risk', 7],
            ['F6', '2026-10-20', 'tanam', 'salad', 'Greenhouse 1'],
        ] as $r) {
            $farms[$r[0]]->records()->create([
                'date' => CarbonImmutable::parse($r[1])->addDays($shift)->toDateString(),
                'type' => $r[2], 'crop_id' => $crops[$r[3]], 'note' => $r[4], 'safety_days' => $r[5] ?? 0,
            ]);
        }

        foreach ([
            ['B5', 'kobis', 30, [2, 4, 6], 'F1'], ['B5', 'tomato', 20, [2, 6], null],
            ['B5', 'brokoli', 8, [2, 4, 6], 'F1'], ['B1', 'kobis', 55, [2, 4, 6], 'F2'],
            ['B1', 'lobak', 20, [2, 6], null], ['B4', 'salad', 15, [2, 4, 6], 'F4'],
            ['B4', 'tomato', 20, [2, 4, 6], null], ['B7', 'pkg:B', null, [2, 6], null],
            ['B3', 'pkg:A', null, [4], null],
        ] as [$buyer, $item, $kg, $days, $farm]) {
            $isPackage = str_starts_with($item, 'pkg:');
            Subscription::create([
                'buyer_id' => $buyers[$buyer]->id,
                'crop_id' => $isPackage ? null : $crops[$item],
                'package_id' => $isPackage ? $packages[substr($item, 4)] : null,
                'kg' => $kg, 'days' => $days,
                'preferred_farm_id' => $farm ? $farms[$farm]->id : null,
            ]);
        }

        $this->user('SejukLink Logistics', 'logistics@demo.test', Role::Logistics);
        $this->user('HasilSegar Admin', 'admin@demo.test', Role::Admin);

        $this->history($crops, $today);
        $this->firstOrder($buyers['B6'], $farms, $crops);
        ChatMessage::post($buyers['B6']->user_id, false, 'Hi, can delivery come before 10 am? We open at 9.');
        ChatMessage::post($buyers['B6']->user_id, true, 'Hi! Vans leave the Shah Alam hub at 9:30, so PJ drops are usually 10 to 11 am. You can also collect at the hub from 9:30 (RM10).');
        ChatMessage::post($farms['F5']->user_id, false, 'Why are my tomatoes not showing in the shop?');
    }

    /** 28 days of made-up one-off demand per crop, used by the forecast. Broccoli rises, lettuce falls. */
    private function history(array $crops, CarbonImmutable $today): void
    {
        mt_srand(42);
        foreach (['kobis' => 18, 'tomato' => 12, 'salad' => 6, 'brokoli' => 4, 'capsicum' => 4, 'lobak' => 10] as $slug => $base) {
            for ($day = 28; $day >= 1; $day--) {
                $trend = match ($slug) {
                    'brokoli' => 0.6 + (28 - $day) * 0.035,
                    'salad' => 1.2 - (28 - $day) * 0.012,
                    default => 1,
                };
                DemandHistory::create(['crop_id' => $crops[$slug], 'date' => $today->subDays($day)->toDateString(),
                    'kg' => (int) round($base * (0.85 + 0.3 * mt_rand() / mt_getrandmax()) * $trend)]);
            }
        }
        mt_srand();
    }

    private function firstOrder(Buyer $buyer, array $farms, array $crops): void
    {
        $goods = 0;
        foreach ([['F2', 'kobis', 10], ['F3', 'tomato', 10], ['F2', 'lobak', 10], ['F4', 'salad', 5], ['F3', 'capsicum', 5]] as [$farm, $crop, $kg]) {
            $listing = $farms[$farm]->listings()->where('crop_id', $crops[$crop])->firstOrFail();
            app(Cart::class)->addListing($buyer, $listing, $kg);
            $goods += $kg * $listing->price;
        }
        app(Checkout::class)->place($buyer, 'door', 'fpx', app(DeliveryCalendar::class)->nextOpenDelivery()->toDateString(),
            app(Pricing::class)->quote($buyer, $goods, 'one-off', 'door')['total']);
    }

    private function user(string $name, string $email, Role $role): User
    {
        $user = new User(['name' => $name, 'email' => $email, 'password' => $this->password, 'phone' => sprintf('012-000 %04d', User::count() + 1)]);
        $user->role = $role;
        $user->save();

        return $user;
    }

    /** @return array<string, Farm> */
    private function farms(CarbonImmutable $today): array
    {
        $farms = [];
        foreach ([
            ['Ladang Ah Seng', 'Kampung Raja', true, true], ['Kebun Pak Mat', 'Tringkap', true, true],
            ['Ladang Kumar', 'Brinchang', false, true], ['Kebun Siti Highland', 'Ringlet', true, true],
            ['Ladang Lim Bros', 'Brinchang', false, true], ['Kebun Bukit Hijau', 'Tringkap', true, false],
        ] as $i => [$name, $area, $mygap, $verified]) {
            $n = $i + 1;
            $farms["F$n"] = Farm::create([
                'user_id' => $this->user($name, "farm$n@demo.test", Role::Farm)->id,
                'name' => $name, 'area' => $area, 'mygap' => $mygap,
                'verified_at' => $verified ? $today->subMonths(3) : null,
            ]);
        }

        return $farms;
    }

    /** @return array<string, Buyer> */
    private function buyers(CarbonImmutable $today): array
    {
        $buyers = [];
        foreach ([
            ['Gerai Sayur Mak Yam', 'Pasar Seksyen 6, Shah Alam', 'Wet-market trader', 'SA', 14, 40],
            ['Kedai Runcit Muthu', 'Seksyen 7, Shah Alam', 'Grocer', 'SA', 0, 3],
            ['Pasar Mini Ah Chong', 'SS2, Petaling Jaya', 'Mini-market', 'PJ', 4, 12],
            ['Gerai Hijau', 'Pasar Seksyen 17, PJ', 'Wet-market trader', 'PJ', 26, 70],
            ['Gerai Raju', 'Pasar Seksyen 16, Shah Alam', 'Wet-market trader', 'SA', 8, 25],
            ['Kedai Barakah', 'Damansara Utama, PJ', 'Grocer', 'PJ', 0, 1],
            ['Katering Kak Ros', 'Kota Damansara, PJ', 'Caterer', 'PJ', 13, 35],
            ['Kafe Daun Pisang', 'Seksyen 13, Shah Alam', 'Café', 'SA', 0, 0],
        ] as $i => [$name, $address, $type, $area, $months, $deliveries]) {
            $n = $i + 1;
            $buyers["B$n"] = Buyer::create([
                'user_id' => $this->user($name, "buyer$n@demo.test", Role::Buyer)->id,
                'name' => $name, 'address' => $address, 'type' => $type, 'area' => $area,
                'subscribed_since' => $months ? $today->subMonthsNoOverflow($months)->toDateString() : null,
                'past_deliveries' => $deliveries,
            ]);
        }

        return $buyers;
    }
}
