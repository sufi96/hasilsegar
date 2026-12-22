<div wire:poll.15s>
    <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-3"><h1>Overview</h1><x-deadline :$delivery :$cutoff /></div>
    <div class="mt-8 grid gap-x-12 gap-y-10 xl:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="space-y-12">
            @if ($last)
                @php $s = $last->summary; $gmv = max(0.01, $s['gmv']); @endphp
                <section>
                    <h2>Where the money went, {{ $last->delivery_date->format('D j M') }}</h2>
                    <div class="mt-4 flex flex-wrap items-baseline gap-x-3"><span class="big text-6xl">{{ rm($s['gmv']) }}</span><span class="text-lg text-muted">of produce sold in {{ $s['orders'] }} orders</span></div>
                    <div class="mt-4 flex h-9 overflow-hidden rounded-sm text-sm font-semibold text-white" role="img" aria-label="Farms {{ rm($s['farms']) }}, our commission {{ rm($s['commission']) }}, loyalty saving {{ rm($s['discount']) }}">
                        <span class="flex items-center bg-leaf-dark pl-3" style="width: {{ $s['farms'] / $gmv * 100 }}%">Farms {{ round($s['farms'] / $gmv * 100) }}%</span><span class="ml-0.5 flex items-center bg-leaf pl-2" style="width: {{ $s['commission'] / $gmv * 100 }}%">Us</span>@if ($s['discount'] > 0)<span class="ml-0.5 bg-[#8cc49b]" style="width: {{ $s['discount'] / $gmv * 100 }}%"></span>@endif</div>
                    <p class="mt-2 text-sm text-muted">Farms {{ rm($s['farms']) }}, our commission {{ rm($s['commission']) }}, saving for loyal subscribers {{ rm($s['discount']) }}.</p>
                    <table class="table mt-6 max-w-2xl">
                        <thead><tr><th scope="col">Result of this trip</th><th scope="col" class="num">RM</th></tr></thead>
                        <tbody>
                            <tr><td>Our commission</td><td class="num">{{ rm($s['commission']) }}</td></tr>
                            <tr><td>Delivery fees</td><td class="num">{{ rm($s['fees']) }}</td></tr>
                            <tr><td>Chilled truck</td><td class="num">{{ rm(-$s['truck']) }}</td></tr>
                            <tr><td>Vans, {{ $s['drops'] }} drops</td><td class="num">{{ rm(-$s['vans']) }}</td></tr>
                            <tr><td>Payment gateway</td><td class="num">{{ rm(-$s['gateway']) }}</td></tr>
                            <tr class="sum"><td>{{ $s['net'] < 0 ? 'Loss' : 'Profit' }}</td><td class="num {{ $s['net'] < 0 ? 'text-bad' : 'text-leaf-dark' }}">{{ rm($s['net']) }}</td></tr>
                        </tbody>
                    </table>
                    @if ($s['net'] < 0)
                        @php $margin = ($s['commission'] + $s['fees'] - $s['vans'] - $s['gateway']) / $s['orders']; @endphp
                        <p class="note note-warn mt-4 max-w-2xl"><x-icon name="truck" /><span>The truck was {{ round($s['load'] * 100) }}% full.@if ($margin > 0) At this order size it needs about {{ ceil($s['truck'] / $margin) }} orders to cover its cost.@endif</span></p>
                    @endif
                </section>
                <section>
                    <h2>Our targets</h2>
                    <table class="table mt-2">
                        <thead><tr><th scope="col">Measure</th><th scope="col" class="num">Now</th><th scope="col" class="hidden sm:table-cell">Target</th><th scope="col">Status</th></tr></thead>
                        <tbody>@foreach ($kpis as [$label, $value, $target, $ok])<tr><td>{{ $label }}<div class="text-sm text-muted sm:hidden">Target {{ $target }}</div></td><td class="num font-bold">{{ $value === null ? '-' : round($value, 1).'%' }}</td><td class="hidden text-muted sm:table-cell">{{ $target }}</td><td>@if ($value === null)No data @elseif ($ok($value))<span class="flex items-center gap-1.5 font-semibold text-leaf-dark"><x-icon name="check-circle" fill class="size-5" />On target</span>@else<span class="flex items-center gap-1.5 font-semibold text-warn"><x-icon name="warning-circle" fill class="size-5" />Off target</span>@endif</td></tr>@endforeach</tbody>
                    </table>
                    <p class="mt-3 text-sm text-muted">Average time from harvest to buyer: {{ $s['avg_hours'] }} hours. All time: {{ $allOrders }} orders, {{ rm($allGmv) }} of produce.</p>
                </section>
            @else
                <section><h2>No results yet</h2><p class="mt-2 max-w-xl text-lg">The money split and targets appear here after the first delivery is settled, at 2:00 pm the day after it arrives.</p></section>
            @endif
        </div>
        <div class="order-first space-y-10 xl:order-none">
            <section><h2>Needs you now</h2>
                <ul class="mt-2 border-t-2 border-ink/70">
                    @forelse (array_filter([[$waitingFarms, 'farm to verify|farms to verify', 'people', 'plant'], [$complaints, 'problem report to decide|problem reports to decide', 'support', 'warning-circle'], [$unread, 'unread chat message|unread chat messages', 'support', 'chat-circle-text']], fn ($t) => $t[0]) as [$n, $text, $page, $icon])
                        <li class="border-b border-line"><a href="{{ route('admin.page', $page) }}" class="flex min-h-14 items-center gap-3 font-semibold hover:bg-tint"><x-icon :name="$icon" class="size-6 text-leaf" />{{ $n }} {{ trans_choice($text, $n) }}<x-icon name="arrow-right" class="ml-auto size-5" /></a></li>
                    @empty<li class="py-3 text-muted">Nothing is waiting.</li>@endforelse
                </ul></section>
            <section><h2>Next delivery</h2>
                <dl class="rows mt-2 border-t-2 border-ink/70"><div class="flex items-baseline justify-between"><dt>Orders so far</dt><dd class="big text-3xl">{{ $openOrders }}</dd></div><div class="flex items-baseline justify-between"><dt>Produce value</dt><dd class="big text-3xl">{{ rm($openGoods) }}</dd></div></dl><p class="text-sm text-muted">Subscriptions join at cut-off.</p></section>
            @if ($running->isNotEmpty())
                <section><h2>On the way</h2><ul class="rows mt-2 border-t-2 border-ink/70">@foreach ($running as $r)<li><b>{{ $r->delivery_date->format('D j M') }}</b>, {{ $r->orders()->count() }} orders<div class="text-muted">{{ ['pack' => 'Farms are harvesting and packing', 'dropoff' => 'Crates are being checked at Brinchang', 'depart' => 'The truck is being loaded', 'hub' => 'On the truck or at the hub', 'deliver' => 'Out for delivery', 'settle' => 'Delivered. Settles at 2:00 pm the next day'][$r->stage()] }}</div></li>@endforeach</ul></section>
            @endif
        </div>
    </div>
</div>
