@php
    $s = fn ($key) => \App\Models\Setting::number($key);
    $rm = fn ($key) => 'RM'.\Illuminate\Support\Number::format($s($key), maxPrecision: 2);
    $pct = fn ($n) => \Illuminate\Support\Number::format($n, maxPrecision: 2).'%';
@endphp
<x-layouts.public title="Fees and rules">
    <h1>Fees and rules</h1>
    <div class="mt-8 space-y-12">
    @foreach ([
        'For businesses' => [
            'Minimum order' => $rm('min_order').' of produce per delivery. Each farm also sets a minimum weight per item.',
            'Delivery fee' => $rm('fee_door').' to your premises, '.$rm('fee_sub').' for subscription orders, or '.$rm('fee_hub').' if you collect at the Shah Alam hub.',
            'Payment' => 'FPX, DuitNow QR or card, charged at cut-off. Payment is simulated in this proof of concept.',
            'Loyal subscribers' => 'Our commission falls to '.$pct($s('loyal_12')).' after 12 months and '.$pct($s('loyal_24')).' after 24 months. You get the saving.',
            'Problems' => 'Report with a photo within 24 hours of delivery.',
        ],
        'For farms' => [
            'Commission' => $pct($s('commission')).' of your produce value. You keep '.$pct(100 - $s('commission')).' of your own price, and we add no mark-up.',
            'Payouts' => 'Every week, minus commission and approved refunds.',
            'Joining' => 'We visit each farm and sign a seller agreement before its produce goes on sale.',
        ],
        'Delivery' => [
            'Days' => 'Tuesday, Thursday and Saturday.',
            'Area' => 'Shah Alam and Petaling Jaya.',
            'Order cut-off' => '10:00 pm, two days before delivery.',
            'Delivery time' => '9:30 am to 1:30 pm, or collect at the hub from 9:30 am.',
            'Freshness' => 'Within 24 hours of harvest, chilled at 2 to 8 °C.',
        ],
    ] as $heading => $rows)
        <section class="grid gap-x-10 gap-y-3 md:grid-cols-[14rem_1fr]"><h2>{{ $heading }}</h2>
            <dl class="rows border-t-2 border-ink/70">@foreach ($rows as $term => $text)<div class="grid gap-x-6 sm:grid-cols-[11rem_1fr]"><dt class="font-semibold">{{ $term }}</dt><dd>{{ $text }}</dd></div>@endforeach</dl></section>
    @endforeach
    </div>
</x-layouts.public>
