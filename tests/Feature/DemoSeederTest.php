<?php

namespace Tests\Feature;

use App\Models\Buyer;
use App\Models\Farm;
use App\Models\FarmRecord;
use App\Models\Listing;
use App\Models\Package;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_matches_the_prototype(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame(6, Farm::count());
        $this->assertSame(1, Farm::whereNull('verified_at')->count());
        $this->assertSame(8, Buyer::count());
        $this->assertSame(11, Listing::count());
        $this->assertSame(9, Subscription::count());
        $this->assertSame(2, Package::count());
        $this->assertSame(16, User::count());
        $this->assertSame(0, FarmRecord::where('date', '>', now()->toDateString())->count());
    }

    public function test_settings_match_the_business_plan(): void
    {
        $this->seed(DemoSeeder::class);

        $expected = ['commission' => 20, 'loyal_12' => 18, 'loyal_24' => 16, 'min_order' => 150,
            'fee_door' => 25, 'fee_sub' => 20, 'fee_hub' => 10, 'truck1_cost' => 650, 'truck1_cap' => 18,
            'truck3_cost' => 1200, 'truck3_cap' => 55, 'van_drop' => 16, 'pay_fee_pct' => 1.5];

        foreach ($expected as $key => $value) {
            $this->assertEquals($value, Setting::number($key), $key);
        }
    }
}
