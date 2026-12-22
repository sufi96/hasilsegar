<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\RolePage;
use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Settings extends Component
{
    use RolePage;

    public const GROUPS = [
        'Commission and minimum order' => ['commission' => 'Commission (%)', 'loyal_12' => 'After 12 months (%)', 'loyal_24' => 'After 24 months (%)', 'min_order' => 'Minimum order (RM)'],
        'Delivery fees' => ['fee_door' => 'To premises (RM)', 'fee_sub' => 'Subscription (RM)', 'fee_hub' => 'Hub collection (RM)'],
        'Our costs' => ['truck1_cost' => '1-tonne truck, per trip (RM)', 'truck1_cap' => '1-tonne truck holds (orders)', 'truck3_cost' => '3-tonne truck, per trip (RM)',
            'truck3_cap' => '3-tonne truck holds (orders)', 'van_drop' => 'Van, per drop (RM)', 'pay_fee_pct' => 'Payment gateway fee (%)'],
    ];

    public array $values = [];

    public function mount(): void
    {
        foreach (array_keys(Setting::DEFAULTS) as $key) {
            $this->values[$key] = Setting::number($key);
        }
    }

    public function save(): void
    {
        $rules = [];
        foreach (array_keys(Setting::DEFAULTS) as $key) {
            $rules["values.$key"] = 'required|numeric|min:0|max:100000';
        }
        $rules['values.commission'] = $rules['values.pay_fee_pct'] = 'required|numeric|min:0|max:100';
        $rules['values.loyal_12'] = 'required|numeric|min:0|lte:values.commission';
        $rules['values.loyal_24'] = 'required|numeric|min:0|lte:values.loyal_12';
        $rules['values.truck1_cap'] = $rules['values.truck3_cap'] = 'required|integer|min:1|max:1000';
        $names = collect(self::GROUPS)->collapse()->mapWithKeys(fn ($label, $key) => ["values.$key" => strtolower(preg_replace('/ \(.*\)/', '', $label))])->all();
        $this->validate($rules, ['lte' => 'This cannot be higher than the rate before it.'], $names);

        DB::transaction(function () {
            foreach (array_keys(Setting::DEFAULTS) as $key) {
                Setting::updateOrCreate(['key' => $key], ['value' => $this->values[$key]]);
            }
            ActivityLog::write('Admin', 'Business settings updated.');
        });
        $this->attempt(fn () => 'Settings saved. They apply to new orders; paid orders keep their old rates.');
    }

    public function render()
    {
        return view('livewire.admin.settings', ['groups' => self::GROUPS]);
    }
}
