<x-layouts.public bleed>
    <section class="on-dark relative isolate bg-leaf-deep text-white">
        <img src="/img/farm-raja.webp" alt="Rows of vegetables on a farm in Kampung Raja, Cameron Highlands" width="1280" height="960" class="absolute inset-0 -z-10 size-full object-cover object-[50%_72%]" fetchpriority="high">
        <div class="absolute inset-0 -z-10 bg-linear-to-t from-leaf-deep via-leaf-deep/80 to-leaf-deep/40 sm:bg-linear-to-r sm:from-leaf-deep sm:from-25% sm:via-leaf-deep/75 sm:to-transparent"></div>
        <div class="wrap pt-10 pb-8 sm:py-12">
            <h1 class="max-w-xl text-4xl leading-none sm:text-5xl">From Cameron Highlands to your stall within 24 hours</h1>
            <p class="mt-3 max-w-md text-white/90 sm:text-lg">You order first, then farms harvest. Every crate can be traced to its farm.</p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('register', ['as' => 'buyer']) }}" class="btn btn-big border-price bg-price hover:border-white">Buy for my business</a>
                <a href="{{ route('register', ['as' => 'farm']) }}" class="btn btn-big border-white bg-leaf-deep/60 text-white hover:border-price">Sell from my farm</a>
            </div>
        </div>
    </section>
    @if ($prices->isNotEmpty())
        <section class="wrap pt-6">
            <div class="flex flex-wrap items-baseline justify-between gap-x-6"><h2>Farm prices for {{ $delivery->format('l j M') }}</h2><p class="text-muted">Order before {{ $cutoff->format('D j M, g:i a') }}</p></div>
            <ul class="-mx-4 mt-3 flex snap-x gap-4 overflow-x-auto px-4 pb-5 sm:mx-0 sm:grid sm:grid-cols-3 sm:overflow-visible sm:px-0 lg:grid-cols-6">
                @foreach ($prices as $listing)
                    <li class="w-36 shrink-0 snap-start scroll-ml-4 sm:w-auto"><a href="{{ auth()->user()?->buyer ? route('buyer.shop') : route('register', ['as' => 'buyer']) }}" class="group block rounded-lg"><span class="relative block"><img src="/img/crops/{{ $listing->crop->slug }}.webp" alt="" width="640" height="640" class="aspect-square w-full rounded-lg object-cover"><x-price :amount="$listing->price" class="absolute -bottom-3 left-2 text-4xl" /></span>
                        <span class="mt-5 block font-semibold group-hover:underline">{{ $listing->crop->name }}</span><span class="block text-sm text-muted">{{ $listing->farm->name }}</span></a></li>
                @endforeach
            </ul>
            <p class="text-sm text-muted">Lowest price set by a farm today. We add no mark-up.</p>
        </section>
    @endif
    <section class="wrap grid gap-10 pt-12 md:grid-cols-2">
        <div><h2>For traders, grocers and kitchens</h2>
            <ul class="rows mt-2"><li>One order from many farms, from RM{{ number_format(\App\Models\Setting::number('min_order')) }} of produce.</li><li>Delivered on Tuesday, Thursday and Saturday to Shah Alam and Petaling Jaya.</li><li>Scan the crate to see the farm, spraying dates and journey.</li></ul></div>
        <div><h2>For highland farms</h2>
            <ul class="rows mt-2"><li>Set your own price and keep {{ 100 - \App\Models\Setting::number('commission') }}% of it.</li><li>Harvest only what is already sold and paid for.</li><li>Get paid every week.</li></ul></div>
    </section>
</x-layouts.public>
