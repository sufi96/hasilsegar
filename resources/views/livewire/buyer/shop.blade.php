<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-10">
    <div>
        <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-3"><h1>Today's market</h1><x-deadline :$delivery :$cutoff /></div>
        <x-flash :$message :$failed :id="$messageId" /><div class="mt-5"></div>

        <div class="-mx-4 flex gap-1 overflow-x-auto border-b border-line px-4 sm:mx-0 sm:px-0" role="group" aria-label="Filter by crop">
            <button class="min-h-12 shrink-0 cursor-pointer border-b-4 px-3 font-semibold {{ $crop ? 'border-transparent text-muted hover:text-ink' : 'border-leaf' }}" wire:click="$set('crop', '')" aria-pressed="{{ $crop ? 'false' : 'true' }}">All</button>
            @foreach ($crops as $c)<button class="min-h-12 shrink-0 cursor-pointer border-b-4 px-3 font-semibold {{ (int) $crop === $c->id ? 'border-leaf' : 'border-transparent text-muted hover:text-ink' }}" wire:click="$set('crop', {{ $c->id }})" aria-pressed="{{ (int) $crop === $c->id ? 'true' : 'false' }}">{{ $c->name }}</button>@endforeach
            <a href="#packages" class="flex min-h-12 shrink-0 items-center gap-2 border-b-4 border-transparent px-3 font-semibold text-leaf-dark"><x-icon name="package" class="size-5" />Packages</a>
        </div>

        <div class="mt-6 gap-x-8 md:columns-2">
            @forelse ($groups as $rows)
                @php $c = $rows[0]['listing']->crop; @endphp
                <section wire:key="g{{ $c->id }}" class="mb-10 break-inside-avoid">
                    <div class="relative"><img src="/img/crops/{{ $c->slug }}.webp" alt="" width="640" height="640" class="aspect-[2/1] w-full rounded-t-lg object-cover">
                        <h2 class="absolute bottom-0 left-0 rounded-tr-lg bg-white pt-2 pr-4 text-2xl">{{ $c->name }}@if ($c->name !== $c->name_en) <span class="font-sans text-base font-normal text-muted" style="font-stretch:100%">{{ $c->name_en }}</span>@endif</h2></div>
                    <ul class="rows">
                        @foreach ($rows as $row)
                            @php $l = $row['listing']; $off = $row['safe'] || $l->ready_kg < $l->moq; @endphp
                            <li wire:key="l{{ $l->id }}">
                                <div class="flex items-start justify-between gap-3">
                                    <div><div class="font-semibold">{{ $l->farm->name }}</div>
                                        <div class="text-sm text-muted">{{ $l->farm->area }}@if ($l->farm->mygap), myGAP certified @endif</div>
                                        <div class="text-sm text-muted">{{ $l->ready_kg }} kg ready, minimum {{ $l->moq }} kg</div>
                                        @if ($ratings[$l->farm_id])<div class="flex items-center gap-1 text-sm"><x-icon name="star" fill class="size-4 text-leaf" />{{ $ratings[$l->farm_id] }} of 5</div>@endif</div>
                                    <x-price :amount="$l->price" class="text-4xl {{ $off ? 'opacity-45' : '' }}" />
                                </div>
                                @if ($row['safe'])<p class="mt-2 flex items-center gap-2 text-sm font-semibold text-warn"><x-icon name="shield-warning" class="size-5" />Sprayed recently. Back from {{ $row['safe']->addDay()->format('j M') }}</p>
                                @elseif ($off)<p class="mt-2 text-sm font-semibold text-muted">Sold out</p>
                                @else
                                    <form wire:submit="add({{ $l->id }})" class="mt-3 flex items-center gap-2">
                                        <x-stepper id="kg{{ $l->id }}" :label="$l->crop->name.' from '.$l->farm->name" :min="$l->moq" :max="$l->ready_kg" wire:model="kg.{{ $l->id }}" />
                                        <button class="btn btn-primary"><x-icon name="plus" />Add</button>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @empty
                <p>No farm sells this crop now. Choose another crop.</p>
            @endforelse
        </div>

        <section id="packages" class="mt-6 scroll-mt-4 border-t-2 border-ink/70 pt-6">
            <h2 class="text-3xl">Ready-made packages</h2>
            <p class="mt-1 text-muted">A full order in one tap, filled from the cheapest farms.</p>
            <div class="mt-5 grid gap-8 md:grid-cols-2">
                @foreach ($packages as $p)
                    <div wire:key="p{{ $p['package']->id }}" class="flex flex-col">
                        <div class="flex h-24 gap-0.5 overflow-hidden rounded-t-lg" aria-hidden="true">@foreach ($p['package']->items as $i)<img src="/img/crops/{{ $i->crop->slug }}.webp" alt="" class="h-full min-w-0 object-cover" style="flex: {{ max(4, $i->kg) }}" loading="lazy">@endforeach</div>
                        <div class="mt-3 flex items-start justify-between gap-4"><div><h3 class="text-2xl">{{ $p['package']->name }}</h3><p class="text-muted">{{ $p['package']->description }}</p></div><x-price :amount="round($p['price'])" :per="null" about class="text-4xl" /></div>
                        <p class="mt-2 mb-4">{{ $p['package']->items->map(fn ($i) => $i->crop->name.' '.$i->kg.' kg')->join(', ') }}</p>
                        <button class="btn mt-auto self-start" wire:click="addPackage({{ $p['package']->id }})"><x-icon name="plus" />Add {{ $p['package']->name }}</button>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <aside class="hidden lg:block" aria-label="Your order">
        <div class="panel sticky top-6">
            <h2>Your order</h2>
            @if ($cart->isEmpty())
                <p class="mt-2 text-muted">Nothing yet. Add produce from any farm; it all arrives together.</p>
            @else
                <ul class="rows mt-1 max-h-[45vh] overflow-y-auto">@foreach ($cart as $i)<li class="flex justify-between gap-3"><div><b>{{ $i->listing->crop->name }}</b> {{ $i->kg }} kg<div class="text-sm text-muted">{{ $i->listing->farm->name }}</div></div><span class="num">{{ rm($i->kg * $i->listing->price) }}</span></li>@endforeach</ul>
            @endif
            <div class="mt-3 border-t-2 border-ink/70 pt-3">
                <div class="flex items-baseline justify-between"><span class="font-semibold">Produce</span><span class="big text-3xl">{{ rm($cartTotal) }}</span></div>
                <progress class="meter mt-3" max="{{ $minimum }}" value="{{ min($minimum, $cartTotal) }}" aria-label="Progress to the minimum order"></progress>
                <p class="mt-1 text-sm">{{ $cartTotal < $minimum ? rm($minimum - $cartTotal).' more to reach the RM'.number_format($minimum).' minimum' : 'Minimum order reached' }}</p>
                @if ($cartCount)<a href="{{ route('buyer.page', 'cart') }}" class="btn btn-primary btn-big mt-4 w-full">Review order</a>@endif
            </div>
        </div>
    </aside>

    @if ($cartCount)
        <a href="{{ route('buyer.page', 'cart') }}" class="fixed inset-x-0 bottom-[calc(4rem+2px+env(safe-area-inset-bottom))] z-20 flex min-h-16 items-center justify-between gap-3 bg-leaf-dark px-4 text-white md:bottom-0 lg:hidden">
            <span><span class="big text-2xl">{{ rm($cartTotal) }}</span><span class="block text-sm">{{ $cartTotal < $minimum ? rm($minimum - $cartTotal).' more to reach the minimum' : 'Minimum order reached' }}</span></span><span class="flex items-center gap-2 font-semibold">Review order<x-icon name="arrow-right" class="size-5" /></span></a>
        <div class="h-16 lg:hidden"></div>
    @endif
</div>
