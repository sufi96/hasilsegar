<div>
    <h1>Subscriptions</h1>
    <p class="mt-2 max-w-2xl text-muted">A standing order for the days you choose. We order it for you at each cut-off. Pause or delete it any time, with no monthly fee.</p>
    <x-flash :$message :$failed :id="$messageId" /><div class="mt-5"></div>
    <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_24rem]">
        <div>
            @if ($subs->isEmpty())
                <p class="border-t-2 border-ink/70 py-6 text-lg">You have no subscriptions yet. Set up your first one here.</p>
            @else
                <ul class="rows border-t-2 border-ink/70">
                    @foreach ($subs as $s)
                        <li class="flex flex-wrap items-center gap-x-4 gap-y-2" wire:key="s{{ $s->id }}">
                            @if ($s->crop)<img src="/img/crops/{{ $s->crop->slug }}-s.webp" alt="" class="size-14 rounded-md object-cover {{ $s->active ? '' : 'opacity-40 grayscale' }}">@else<span class="grid size-14 place-items-center rounded-md bg-tint text-leaf"><x-icon name="package" class="size-8" /></span>@endif
                            <div class="min-w-44 flex-1"><b>{{ $s->package?->name ?? $s->crop->name.', '.$s->kg.' kg' }}</b> @unless ($s->active)<span class="tag tag-warn">Paused</span>@endunless
                                <div class="mt-1 flex gap-1">@foreach (\App\Support\DeliveryCalendar::DAY_NAMES as $day => $name)<span class="grid h-6 w-10 place-items-center rounded-sm text-sm font-semibold {{ in_array($day, $s->days, true) ? 'bg-leaf-dark text-white' : 'bg-tint text-muted line-through' }}">{{ $name }}</span>@endforeach</div>
                                <div class="mt-1 text-sm text-muted">{{ $s->preferredFarm ? 'From '.$s->preferredFarm->name : 'Best available farm' }}</div></div>
                            <div class="flex"><button class="btn btn-text" wire:click="toggle({{ $s->id }})"><x-icon :name="$s->active ? 'pause' : 'play'" />{{ $s->active ? 'Pause' : 'Turn on' }}</button><x-confirm class="btn btn-text" title="Delete this subscription?" text="To stop for a while, use Pause instead. You keep your loyalty months." yes="Delete subscription" action="delete({{ $s->id }})">Delete</x-confirm></div>
                        </li>
                    @endforeach
                </ul>
            @endif
            @if ($totals->isNotEmpty())
                <h2 class="mt-8">Estimated produce per delivery</h2>
                <dl class="mt-3 grid grid-cols-3 gap-4">@foreach ($totals as $day => $total)<div class="border-t-4 pt-2 {{ $total < $minimum ? 'border-bad' : 'border-leaf' }}"><dt class="text-muted">{{ \App\Support\DeliveryCalendar::DAY_NAMES[$day] }}</dt><dd class="big text-2xl sm:text-3xl">{{ rm($total) }}</dd>@if ($total < $minimum)<dd class="mt-1 text-sm font-semibold text-bad">Below RM{{ number_format($minimum) }}. Add {{ rm($minimum - $total) }} or it is skipped.</dd>@endif</div>@endforeach</dl>
            @endif
            <fieldset class="mt-10"><legend class="head text-2xl">Delivery for subscription orders</legend>
                @foreach (['door' => ['To my premises', $fees['sub']], 'hub' => ['I collect at the Shah Alam hub', $fees['hub']]] as $value => [$text, $fee])
                    <label class="choice"><input type="radio" wire:model.live="pickup" name="sub-pickup" value="{{ $value }}"><span class="flex-1">{{ $text }}</span><span class="num">{{ rm($fee) }}</span></label>
                @endforeach
            </fieldset>
            <p class="mt-8"><b>Your loyalty saving is {{ $rates[0] - $rate }}%.</b> You have subscribed for {{ $months }} {{ $months === 1 ? 'month' : 'months' }}. The saving is {{ $rates[0] - $rates[1] }}% after 12 months and {{ $rates[0] - $rates[2] }}% after 24.</p>
        </div>
        <form wire:submit="create" class="panel space-y-5 self-start">
            <h2>New subscription</h2>
            <x-input label="Item" model="item" live><option value="">Choose one</option>
                @foreach ($packages as $p)<option value="package:{{ $p->id }}">{{ $p->name }}</option>@endforeach
                @foreach ($crops as $c)<option value="crop:{{ $c->id }}">{{ $c->name }}</option>@endforeach</x-input>
            @if (str_starts_with($item, 'crop:'))<x-input label="Kg each time" model="kg" type="number" inputmode="numeric" min="1" />@endif
            <fieldset><legend class="font-semibold">Delivery days</legend>
                <div class="mt-1.5 grid grid-cols-3 gap-2">@foreach (\App\Support\DeliveryCalendar::DAY_NAMES as $day => $name)<label class="flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-md border-2 border-[#7f8d83] bg-white font-semibold has-checked:border-leaf-dark has-checked:bg-leaf-dark has-checked:text-white has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-ink"><input type="checkbox" class="sr-only" wire:model="days" value="{{ $day }}">{{ $name }}</label>@endforeach</div>
                @error('days')<p class="mt-1 font-semibold text-bad">{{ $message }}</p>@enderror
            </fieldset>
            <x-input label="Preferred farm" model="farmId"><option value="">Best available farm</option>@foreach ($farms as $f)<option value="{{ $f->id }}">{{ $f->name }}</option>@endforeach</x-input>
            <button class="btn btn-primary btn-big w-full">Create subscription</button>
        </form>
    </div>
</div>
