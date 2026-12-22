<x-layouts.public title="How it works">
    <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]">
        <div class="lg:sticky lg:top-8 lg:self-start"><h1>How a delivery works</h1>
            <p class="mt-4 text-lg">Farms sell to businesses. HasilSegar checks the farms, collects payment and arranges chilled delivery. We never buy or store the produce.</p>
            <img src="/img/farm-bertam.webp" alt="Vegetable farms and rain shelters in the Bertam Valley, Cameron Highlands" width="1280" height="720" class="mt-6 rounded-lg"></div>
        <ol class="ml-6">
            @foreach ([
                ['Two days before, until 10:00 pm', 'Businesses order', 'Subscription orders are added automatically.', 'shopping-cart'],
                ['Two days before, 10:00 pm', 'Orders close', 'Payment is charged. Farms get their pick lists and QR labels.', 'clock-countdown'],
                ['The day before', 'Farms harvest and pack', 'Only what was sold. First scan.', 'plant'],
                ['2:30 to 4:00 am', 'Brinchang check', 'Every crate is scanned, weighed and graded. Second scan.', 'scales'],
                ['4:00 to 8:00 am', 'Chilled truck', 'About 200 km to Shah Alam at 2 to 8 °C.', 'truck'],
                ['8:00 to 9:30 am', 'Shah Alam hub', 'Crates are sorted onto vans. Third scan.', 'warehouse'],
                ['9:30 am to 1:30 pm', 'Delivery', 'Vans deliver to the buyer. Fourth scan.', 'storefront'],
                ['The next day', 'Confirm and pay', 'Buyers have 24 hours to report a problem. Farms are paid weekly.', 'hand-coins'],
            ] as [$when, $step, $text, $icon])
                <li class="relative border-l-4 border-leaf/25 pb-8 pl-10 last:border-transparent last:pb-0"><span class="absolute top-0 -left-[1.625rem] grid size-12 place-items-center rounded-full bg-leaf-dark text-white"><x-icon :name="$icon" /></span><div class="text-muted">{{ $when }}</div><h2>{{ $step }}</h2><p class="mt-1">{{ $text }}</p></li>
            @endforeach
        </ol>
    </div>
</x-layouts.public>
