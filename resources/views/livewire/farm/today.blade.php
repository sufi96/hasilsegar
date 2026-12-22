<div @unless ($sheet) wire:poll.15s @endunless>
    @if ($sheet)@teleport('body')<x-qr-labels :run="$sheet['run']" :labels="$sheet['labels']" :$farm />@endteleport @endif
    <x-flash :$message :$failed :id="$messageId" />
    @unless ($farm->verified_at)
        <div class="note note-warn mb-6"><x-icon name="clock-countdown" /><p><b>Your farm is waiting for HasilSegar verification.</b> We will arrange a farm visit and seller agreement. You can add your produce now. Buyers will see it after that.</p></div>
    @endunless
    @forelse ($runs as $r)
        @php [$todo, $done] = $r['crates']->partition(fn ($c) => $c->scans->isEmpty()); $total = $r['crates']->count(); @endphp
        <section wire:key="run{{ $r['run']->id }}" class="mb-14">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div><h1>Harvest {{ $r['harvest']->format('l j M') }}</h1><p class="mt-1 text-muted">Bring the crates to Brinchang on {{ $r['run']->delivery_date->format('l') }}, 2:30 to 4:00 am.</p></div>
                <button class="btn" wire:click="showLabels({{ $r['run']->id }})"><x-icon name="qr-code" />Print QR labels</button>
            </div>
            <ul class="mt-5 grid gap-2 sm:gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($r['crates']->groupBy('crop_id') as $crates)
                    <li class="relative overflow-hidden rounded-lg text-white"><img src="/img/crops/{{ $crates[0]->crop->slug }}.webp" alt="" class="h-24 w-full object-cover sm:h-40"><div class="absolute inset-0 bg-linear-to-t from-leaf-deep via-leaf-deep/55 to-transparent"></div>
                        <div class="absolute inset-x-4 bottom-3 flex items-end justify-between"><span class="head text-2xl">{{ $crates[0]->crop->name }}</span><span class="big text-5xl">{{ $crates->sum('kg') }}<span class="text-2xl"> kg</span></span></div></li>
                @endforeach
            </ul>
            <div class="mt-8 grid gap-10 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <div>
                    <div class="flex items-baseline justify-between"><h2>Crates to pack</h2><span class="font-semibold">{{ $done->count() }} of {{ $total }} packed</span></div>
                    <progress class="meter mt-2" max="{{ $total }}" value="{{ $done->count() }}" aria-label="Crates packed"></progress>
                    <ul class="rows mt-2">
                        @foreach ($todo->concat($done) as $crate)
                            <li class="flex items-center gap-3 {{ $crate->scans->isNotEmpty() ? 'text-muted' : '' }}" wire:key="c{{ $crate->id }}">
                                <x-icon :name="$crate->scans->isNotEmpty() ? 'check-circle' : 'package'" :fill="$crate->scans->isNotEmpty()" class="size-7 shrink-0 text-leaf" />
                                <div class="min-w-0 flex-1"><b>{{ $crate->crop->name }}, {{ $crate->kg }} kg</b><div class="text-sm text-muted">{{ $crate->order->buyer->name }}, {{ $crate->codeText() }}</div></div>
                                @if ($crate->scans->isNotEmpty())<span class="font-semibold">Packed</span>
                                @elseif (config('app.demo'))<button class="btn btn-text" wire:click="$set('code', '{{ $crate->codeText() }}')">Use code (demo)</button>@endif
                            </li>
                        @endforeach
                    </ul>
                </div>
                @if ($loop->first && $todo->isNotEmpty())
                    <form wire:submit="scan" class="panel order-first self-start lg:order-none"><h2>Packed a crate?</h2><p class="mt-1 mb-4 text-muted">Stick its label on, then scan it.</p>
                        <x-scanner :submit="['scan']" auto /><button class="btn btn-primary btn-big mt-4 w-full">Mark as packed</button></form>
                @elseif ($todo->isEmpty())
                    <div class="note note-good self-start"><x-icon name="check-circle" fill /><p><b>All crates are packed.</b> Keep them cool until you leave for Brinchang.</p></div>
                @endif
            </div>
        </section>
    @empty
        <h1>Nothing to harvest yet</h1>
        <p class="mt-2 text-lg text-muted">Orders for {{ $delivery->format('l j M') }} close on {{ $cutoff->format('D j M, g:i a') }}. Your pick list appears here after that.</p>
    @endforelse
    <div class="{{ $runs->isEmpty() ? 'mt-8' : 'border-t-2 border-ink/70 pt-6' }} grid gap-10 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <section>
            <h2>Orders so far for {{ $delivery->format('l j M') }}</h2>
            <p class="text-muted">Can still change until {{ $cutoff->format('D j M, g:i a') }}. Do not harvest yet.</p>
            @if ($soFar->isEmpty())<p class="mt-4">No orders for your farm yet.</p>
            @else
                <table class="table mt-3"><thead><tr><th scope="col">Crop</th><th scope="col" class="num">Ordered</th><th scope="col" class="num">Subscribed</th></tr></thead>
                    <tbody>@foreach ($soFar as $row)<tr><td><x-crop :crop="$row['crop']" /></td><td class="num text-lg font-semibold">{{ $row['ordered'] }} kg</td><td class="num text-lg font-semibold">{{ $row['subscribed'] }} kg</td></tr>@endforeach</tbody></table>
            @endif
        </section>
        <dl class="rows self-start">
            <div class="flex items-baseline justify-between"><dt>Next payout</dt><dd class="big text-3xl">{{ rm($due) }}</dd></div>
            <div class="flex items-baseline justify-between"><dt>Buyer rating</dt><dd class="font-semibold">{{ $rating ? $rating.' of 5' : 'None yet' }}</dd></div>
            <div class="flex items-baseline justify-between"><dt>Records complete</dt><dd class="font-semibold">{{ $records }}%</dd></div>
        </dl>
    </div>
</div>
