<div wire:poll.15s>
    @if (! $run)
        <h1>No run yet</h1>
        <p class="mt-2 text-lg text-muted">The run for {{ $delivery->format('l j M') }} appears here after orders close on {{ $cutoff->format('D j M, g:i a') }}.</p>
    @else
        @php $now = ['pack' => 1, 'dropoff' => 1, 'depart' => 2, 'hub' => 3, 'deliver' => 4, 'settle' => 5][$stage]; @endphp
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div><h1>{{ $run->delivery_date->format('l j M') }}</h1><p class="mt-1 text-muted">{{ count($route) }} orders, {{ collect($route)->sum(fn ($s) => $s['order']->crates->sum('kg')) }} kg, {{ $run->truck_name }}</p></div>
            @if ($runs->count() > 1)<div class="flex gap-2" role="group" aria-label="Choose a run">@foreach ($runs as $r)<button class="btn {{ $r->id === $run->id ? 'border-ink' : '' }}" wire:click="choose({{ $r->id }})" aria-pressed="{{ $r->id === $run->id ? 'true' : 'false' }}">{{ $r->delivery_date->format('D j M') }}</button>@endforeach</div>@endif
        </div>
        <ol class="mt-6 flex">
            @foreach ([['Brinchang', 'scales'], ['Truck', 'truck'], ['Hub', 'warehouse'], ['Buyers', 'storefront']] as $n => [$name, $icon])
                <li @if ($now === $n + 1) aria-current="step" @endif class="relative flex-1 text-center font-semibold {{ $now < $n + 1 ? 'text-muted' : '' }}">
                    @if ($n)<span class="absolute top-6 right-1/2 h-1 w-full {{ $now > $n ? 'bg-leaf' : 'bg-line' }}"></span>@endif
                    <span class="relative z-10 mx-auto mb-1 grid size-13 place-items-center rounded-full {{ $now === $n + 1 ? 'bg-price text-ink' : ($now > $n + 1 ? 'bg-leaf text-white' : 'border-2 border-line bg-white') }}"><x-icon :name="$now > $n + 1 ? 'check' : $icon" class="size-7" /></span>{{ $name }}</li>
            @endforeach
        </ol>
        <x-flash :$message :$failed :id="$messageId" /><div class="mt-8"></div>
        <div class="grid gap-10 lg:grid-cols-[26rem_minmax(0,1fr)]">
            <div class="space-y-8">
                @if (in_array($stage, ['pack', 'dropoff'], true))
                    <form wire:submit="scan(2)" class="panel">
                        <h2>Check crates</h2><p class="mt-1 mb-4">2:30 to 4:00 am. <b>{{ count($ready) }} ready</b>@if ($waiting->count() > count($ready)), {{ $waiting->count() - count($ready) }} not packed yet @endif</p>
                        <x-scanner :submit="['scan', 2]" />
                        <div class="mt-5 grid grid-cols-2 items-end gap-4"><x-input label="Weight (kg)" model="weight" type="number" inputmode="decimal" step="0.01" min="0.01" />
                            <x-input label="Grade" model="grade">@foreach (\App\Services\CrateScanner::GRADES as $g)<option>{{ $g }}</option>@endforeach</x-input></div>
                        <button class="btn btn-primary btn-big mt-5 w-full">Save crate</button>
                    </form>
                @elseif ($stage === 'depart')
                    <section class="panel"><h2>Load the truck</h2><p class="mt-1 mb-5">All crates are checked. Load them and leave by 4:00 am.</p><button class="btn btn-primary btn-big w-full" wire:click="depart"><x-icon name="truck" />The truck is leaving</button></section>
                @elseif ($stage === 'hub')
                    <form wire:submit="scan(3)" class="panel"><h2>Scan into the hub</h2><p class="mt-1 mb-4">8:00 to 9:30 am. <b>{{ $waiting->count() }} left</b></p><x-scanner :submit="['scan', 3]" auto /><button class="btn btn-primary btn-big mt-5 w-full">Save crate</button></form>
                @elseif ($stage === 'deliver')
                    <form wire:submit="scan(4)" class="panel"><h2>Hand over to the buyer</h2><div class="mt-4 mb-5"><x-input label="Received by" model="receivedBy" hint="Name of the person who takes the crates." /></div><x-scanner :submit="['scan', 4]" /><button class="btn btn-primary btn-big mt-5 w-full">Mark as delivered</button></form>
                @else
                    <div class="note note-good"><x-icon name="flag-checkered" /><p><b>All delivered.</b> Buyers can report problems until 24 hours after delivery.</p></div>
                @endif
                @if ($run->departed_at)
                    <section>
                        <h2>Truck temperature</h2><p class="text-muted">Keep it between 2 and 8 °C. Left Brinchang at {{ $run->departed_at->format('g:i a') }}.</p>
                        <ul class="mt-3 flex flex-wrap gap-4">@forelse ($run->temperatures as $t)<li class="{{ $t->inRange() ? '' : 'text-bad' }}"><span class="big text-3xl">{{ $t->celsius }}°</span><span class="block text-sm {{ $t->inRange() ? 'text-muted' : 'font-semibold' }}">{{ $t->read_at->format('g:i a') }}{{ $t->inRange() ? '' : ', out of range' }}</span></li>@empty<li>No readings yet.</li>@endforelse</ul>
                        @if ($stage === 'hub')<form wire:submit="logTemperature" class="mt-4 flex items-end gap-2"><div class="flex-1"><x-input label="Temperature (°C)" model="celsius" type="number" inputmode="decimal" step="0.1" /></div><button class="btn"><x-icon name="thermometer-cold" />Save reading</button></form>@endif
                    </section>
                @endif
            </div>
            <div class="space-y-10">
                @if ($waiting->isNotEmpty())
                    <section><h2>Crates still to scan</h2>
                        <ul class="rows mt-2 border-t-2 border-ink/70">
                            @foreach ($waiting as $c)
                                <li class="flex flex-wrap items-center gap-x-3 gap-y-1" wire:key="w{{ $c->id }}">
                                    <img src="/img/crops/{{ $c->crop->slug }}-s.webp" alt="" class="size-12 rounded-md object-cover {{ in_array($c->id, $ready, true) ? '' : 'opacity-40' }}">
                                    <div class="min-w-36 flex-1"><b>{{ $c->crop->name }}, {{ $c->kg }} kg</b><div class="text-sm text-muted">{{ $c->farm->name }}, {{ $c->order->number() }}</div></div>
                                    @unless (in_array($c->id, $ready, true))<span class="tag tag-warn">Not packed</span>@elseif (config('app.demo'))<button class="btn btn-text" wire:click="useCode({{ $c->id }})">Use code (demo)</button>@endunless
                                    @if ($stage !== 'hub')<x-confirm class="btn btn-text" title="Is this crate missing?" text="It is taken out of the order and the buyer is refunded. This cannot be undone." yes="Mark as missing" action="missing({{ $c->id }})">Missing</x-confirm>@endif
                                </li>
                            @endforeach
                        </ul></section>
                @endif
                <section><h2>Delivery route</h2>
                    <ol class="rows mt-2 border-t-2 border-ink/70">
                        @foreach ($route as $stop)
                            @php $o = $stop['order']; $left = $o->crates->filter(fn ($c) => $c->scans->count() === 3); @endphp
                            <li class="grid grid-cols-[4.5rem_1fr_auto] gap-3" wire:key="r{{ $o->id }}">
                                <span class="head text-2xl">{{ $stop['eta']->format('g:i') }}</span>
                                <div><b>{{ $o->buyer->name }}</b><div>{{ $o->pickup === 'hub' ? 'Collects at the hub' : $o->buyer->address }}</div>@unless ($o->status->isDelivered())<div class="-ml-2 flex">@if ($o->buyer->user->phone)<a class="btn btn-text" href="tel:{{ preg_replace('/[^+0-9]/', '', $o->buyer->user->phone) }}"><x-icon name="phone" />Call</a>@endif @if ($o->pickup === 'door')<a class="btn btn-text" href="https://www.google.com/maps/search/?api=1&query={{ urlencode($o->buyer->address) }}" target="_blank" rel="noopener noreferrer"><x-icon name="map-trifold" />Map</a>@endif</div>@endunless<div class="text-sm text-muted">{{ $o->crates->count() }} crates, {{ $o->crates->sum('kg') }} kg{{ $o->received_by ? ". Received by {$o->received_by}" : '' }}</div>
                                    @if ($stage === 'deliver' && config('app.demo') && $left->isNotEmpty())<div class="-ml-2 flex flex-wrap">@foreach ($left as $c)<button class="btn btn-text" wire:click="useCode({{ $c->id }})">{{ $c->crop->name }} {{ $c->kg }} kg (demo)</button>@endforeach</div>@endif</div>
                                @if ($o->status->isDelivered())<x-icon name="check-circle" fill class="size-7 text-leaf" /><span class="sr-only">Delivered</span>@endif
                            </li>
                        @endforeach
                    </ol></section>
            </div>
        </div>
    @endif
</div>
