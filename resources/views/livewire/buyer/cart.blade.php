<div>
    <h1>Your cart</h1>
    <x-flash :$message :$failed :id="$messageId" /><div class="mt-4"></div>
    @if ($items->isEmpty())
        <div class="flex flex-col items-start gap-4 py-6"><x-icon name="basket" class="size-14 text-leaf" /><p class="text-lg">Your cart is empty. Add produce from any farm; it all arrives together.</p><a href="{{ route('buyer.shop') }}" class="btn btn-primary">Go to shop</a></div>
    @else
        <x-deadline :$delivery :$cutoff />
        <div class="mt-6 grid gap-10 lg:grid-cols-[minmax(0,1fr)_24rem]">
            <div>
                <ul class="rows border-t-2 border-ink/70">
                    @foreach ($items as $i)
                        <li wire:key="i{{ $i->id }}">
                            <div class="flex flex-wrap items-center gap-3"><img src="/img/crops/{{ $i->listing->crop->slug }}-s.webp" alt="" class="size-14 rounded-md object-cover">
                                <div class="min-w-40 flex-1"><b>{{ $i->listing->crop->name }}{{ $i->package ? ", {$i->kg} kg" : '' }}</b><div class="text-sm text-muted">{{ $i->listing->farm->name }}, {{ rm($i->listing->price) }} per kg{{ $i->package ? ', '.$i->package->name : '' }}</div></div>
                                <div class="ml-auto flex items-center gap-3">@unless ($i->package)<x-stepper wire:key="q{{ $i->id }}-{{ $i->kg }}-{{ $messageId }}" id="q{{ $i->id }}" :label="$i->listing->crop->name" :min="$i->listing->moq" :max="$i->listing->ready_kg" value="{{ $i->kg }}" x-on:change.debounce.350ms="$wire.setKg({{ $i->id }}, $event.target.value)" />@endunless
                                <span class="num w-20 font-semibold">{{ rm($i->kg * $i->listing->price) }}</span>
                                <button class="grid size-11 cursor-pointer place-items-center rounded-md text-muted hover:bg-tint hover:text-bad" wire:click="remove({{ $i->id }})" aria-label="Remove {{ $i->listing->crop->name }} from {{ $i->listing->farm->name }}"><x-icon name="trash" /></button></div></div>
                            @isset($problems[$i->id])<p class="mt-1 font-semibold text-bad">{{ $problems[$i->id] }}</p>@endisset
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('buyer.shop') }}" class="btn btn-text mt-2"><x-icon name="plus" />Add more produce</a>
            </div>
            <form wire:submit="place" class="panel self-start">
                <fieldset><legend class="head text-2xl">Delivery</legend>
                    @foreach (['door' => 'To my premises, 9:30 am to 1:30 pm', 'hub' => 'I collect at the Shah Alam hub from 9:30 am'] as $value => $text)
                        <label class="choice"><input type="radio" wire:model.live="pickup" name="pickup" value="{{ $value }}"><span class="flex-1">{{ $text }}</span><span class="num">{{ rm($fees[$value]) }}</span></label>
                    @endforeach
                </fieldset>
                <fieldset class="mt-5"><legend class="head text-2xl">Payment</legend><p class="text-sm text-muted">Simulated. No real money is taken.</p>
                    @foreach ($methods as $value => $text)<label class="choice"><input type="radio" wire:model="payMethod" name="pay" value="{{ $value }}">{{ $text }}</label>@endforeach
                </fieldset>
                <dl class="mt-5 space-y-2 border-t-2 border-ink/70 pt-4">
                    <div class="flex justify-between"><dt>Produce</dt><dd class="num">{{ rm($quote['goods']) }}</dd></div>
                    @if ($quote['discount'] > 0)<div class="flex justify-between text-leaf-dark"><dt>Loyal subscriber saving</dt><dd class="num">{{ rm(-$quote['discount']) }}</dd></div>@endif
                    <div class="flex justify-between"><dt>Delivery</dt><dd class="num">{{ rm($quote['fee']) }}</dd></div>
                    <div class="flex items-baseline justify-between pt-1"><dt class="text-lg font-bold">Total</dt><dd class="big text-4xl">{{ rm($quote['total']) }}</dd></div>
                </dl>
                @if ($quote['goods'] < $minimum)
                    <div class="mt-4"><progress class="meter" max="{{ $minimum }}" value="{{ $quote['goods'] }}" aria-label="Progress to the minimum order"></progress><p class="mt-1 font-semibold text-warn">Add {{ rm($minimum - $quote['goods']) }} more. Each delivery needs RM{{ number_format($minimum) }} of produce.</p></div>
                @endif
                <button class="btn btn-primary btn-big mt-5 w-full" @disabled($quote['goods'] < $minimum || $problems->isNotEmpty())>Place order</button>
                <p class="mt-3 text-sm text-muted">Charged on {{ $cutoff->format('D j M, g:i a') }}. You can cancel until then.</p>
            </form>
        </div>
    @endif
</div>
