<div>
    <div class="flex flex-wrap items-end justify-between gap-3"><div><h1>My produce</h1><p class="mt-1 text-muted">You set the price. We add no mark-up.</p></div>@unless ($open)<button class="btn btn-primary" wire:click="add"><x-icon name="plus" />Add produce</button>@endunless</div>
    <x-flash :$message :$failed :id="$messageId" /><div class="mt-5"></div>
    @if ($open)
        <form wire:submit="save" class="panel mb-8 grid gap-x-8 gap-y-5 lg:grid-cols-2">
            <h2 class="lg:col-span-2">{{ $editing ? 'Edit '.$crops->firstWhere('id', $cropId)->name : 'Add produce' }}</h2>
            <div class="space-y-5">
                @unless ($editing)<x-input label="Crop" model="cropId" live><option value="">Choose one</option>@foreach ($crops as $crop)<option value="{{ $crop->id }}">{{ $crop->name }}{{ $crop->name === $crop->name_en ? '' : " ($crop->name_en)" }}</option>@endforeach</x-input>@endunless
                <div class="grid grid-cols-2 items-end gap-4"><x-input label="Ready in the field (kg)" model="readyKg" type="number" inputmode="numeric" min="0" /><x-input label="Smallest order (kg)" model="moq" type="number" inputmode="numeric" min="1" /></div>
                <x-input label="Your price per kg (RM)" model="price" type="number" inputmode="decimal" step="0.05" min="0.1" live />
            </div>
            <div class="flex flex-col justify-end gap-4">
                @if ($hint)
                    <div class="flex items-center gap-5">@if (is_numeric($price))<x-price :amount="$price" class="text-6xl" />@endif
                        <div>@if (is_numeric($price))<p class="text-lg">You receive <b>{{ rm($price * (100 - $commission) / 100) }}</b> per kg after {{ $commission + 0 }}% commission.</p>@endif
                            <p class="mt-1 text-muted">Most farms ask {{ rm($hint['low']) }} to {{ rm($hint['high']) }}.@if (abs($hint['trend']) > 10) Demand is {{ $hint['trend'] > 0 ? 'up' : 'down' }} {{ abs($hint['trend']) }}% on the week before.@endif</p></div></div>
                @endif
                <div class="flex gap-2"><button class="btn btn-primary">Save produce</button><button type="button" class="btn btn-text" wire:click="close">Cancel</button></div>
            </div>
        </form>
    @endif
    @if ($listings->isEmpty())
        <p class="border-t-2 border-ink/70 py-6 text-lg">You have no produce yet. Add what is ready in your field.</p>
    @else
        <ul class="grid gap-x-8 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($listings as $row)
                @php $l = $row['listing']; $sold = $l->ready_kg < $l->moq; @endphp
                <li wire:key="l{{ $l->id }}">
                    <div class="relative"><img src="/img/crops/{{ $l->crop->slug }}.webp" alt="" class="aspect-[2/1] w-full rounded-lg object-cover {{ $row['safe'] || $sold ? 'grayscale' : '' }}"><x-price :amount="$l->price" class="absolute -bottom-3 left-3 text-5xl" /></div>
                    <div class="mt-6 flex items-start justify-between gap-3">
                        <div><h2>{{ $l->crop->name }}</h2><p>{{ $l->ready_kg }} kg ready, smallest order {{ $l->moq }} kg</p>
                            @if (! $farm->verified_at)<span class="tag tag-warn mt-2">Hidden until verified</span>
                            @elseif ($row['safe'])<span class="tag tag-bad mt-2">Sprayed: harvest from {{ $row['safe']->format('j M') }}</span>
                            @elseif ($sold)<span class="tag mt-2">Sold out</span>
                            @else<span class="tag tag-good mt-2">On sale</span>@endif</div>
                        <button class="btn" wire:click="edit({{ $l->id }})" aria-label="Edit {{ $l->crop->name }}"><x-icon name="pencil-simple" />Edit</button></div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
