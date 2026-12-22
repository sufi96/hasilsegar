        @php
            $step = $o->status->step(); $refunds = $o->payments->where('type', 'refund')->sum('amount');
            $stages = [['Placed', 1], ['Paid', 2], ['Packed', 3], ['Checked', 4], ['On truck', 5], ['At hub', 6], ['Delivered', 7]];
        @endphp

            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>@unless ($folded ?? false)<h2 class="text-3xl">{{ $o->delivery_date->format('D j M') }}</h2>@endunless<p class="text-muted">{{ $o->number() }}, {{ $o->source === 'sub' ? 'subscription' : 'one-off order' }}, {{ $o->pickup === 'hub' ? 'hub collection' : 'to your premises' }}</p></div>
                <span class="tag text-base {{ $o->status->isDelivered() ? 'tag-good' : ($step ? '' : 'tag-warn') }}">{{ $o->status->label() }}</span>
            </div>
            @if ($step)
                <ol class="mt-5 flex" aria-hidden="true">
                    @foreach ($stages as [$name, $n])
                        <li class="relative flex-1 text-center text-xs sm:text-sm {{ $step >= $n ? 'font-semibold' : 'text-muted' }}">
                            @unless ($loop->first)<span class="absolute top-2 right-1/2 h-1 w-full {{ $step >= $n ? 'bg-leaf' : 'bg-line' }}"></span>@endunless
                            <span class="relative z-10 mx-auto mb-1.5 block size-5 rounded-full border-4 {{ min($step, 7) === $n ? 'border-leaf-dark bg-price' : ($step > $n ? 'border-leaf bg-leaf' : 'border-line bg-white') }}"></span>
                            <span class="{{ min($step, 7) === $n || in_array($n, [1, 7], true) ? '' : 'hidden sm:inline' }}">{{ $name }}</span></li>
                    @endforeach
                </ol>
            @endif
            <div class="mt-4 grid gap-x-10 gap-y-4 lg:grid-cols-[minmax(0,1fr)_18rem]">
                <ul class="rows">
                    @foreach ($o->items as $i)
                        <li wire:key="i{{ $i->id }}">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1"><img src="/img/crops/{{ $i->crop->slug }}-s.webp" alt="" class="size-12 rounded-md object-cover {{ $i->removed_reason ? 'opacity-40 grayscale' : '' }}">
                                <div class="min-w-32 flex-1"><b class="{{ $i->removed_reason ? 'line-through' : '' }}">{{ $i->crop->name }}, {{ $i->kg }} kg</b><div class="text-sm text-muted">{{ $i->farm->name }}{{ $i->package ? ', '.$i->package->name : '' }}{{ $i->backup ? ', backup farm' : '' }}</div></div>
                                <span class="num">{{ rm($i->value()) }}</span>
                                <div class="flex w-full justify-end sm:w-auto">@if ($i->code && ! $i->removed_reason)<a class="btn btn-text" href="{{ route('trace', $i->code) }}">Trace</a>@endif @if (in_array($i->id, $canReport, true) && $reporting !== $i->id)<button class="btn btn-text" wire:click="startReport({{ $i->id }})">Report a problem</button>@endif</div></div>
                            @if ($i->removed_reason)<p class="mt-1 text-sm font-semibold text-warn">Refunded: {{ $i->removed_reason }}.</p>@endif
                            @if ($i->complaint)<p class="mt-1"><span class="tag {{ $i->complaint->status === 'refunded' ? 'tag-good' : 'tag-warn' }}">{{ ['open' => 'Problem reported, we are checking', 'refunded' => 'Refunded '.rm($i->complaint->amount), 'rejected' => 'Refund not approved'][$i->complaint->status] }}</span></p>@endif
                            @if ($reporting === $i->id)
                                <form wire:submit="report" class="panel mt-3 max-w-lg space-y-5">
                                    <x-input label="What went wrong?" model="reason"><option value="">Choose one</option>@foreach (\App\Models\Complaint::REASONS as $r)<option>{{ $r }}</option>@endforeach</x-input>
                                    <x-input label="Photo" model="photo" type="file" accept="image/jpeg,image/png,image/webp" hint="Needed unless the crate did not arrive." />
                                    <p wire:loading wire:target="photo">Uploading photo...</p>
                                    <x-input label="Note (optional)" model="note" maxlength="250" />
                                    <div class="flex gap-2"><button class="btn btn-primary" wire:loading.attr="disabled" wire:target="photo">Send report</button><button type="button" class="btn btn-text" wire:click="stopReport">Cancel</button></div>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <div>
                    <dl class="space-y-1">
                        <div class="flex justify-between"><dt>Delivery</dt><dd class="num">{{ rm($o->fee) }}</dd></div>
                        @if ($o->discount > 0)<div class="flex justify-between"><dt>Loyal subscriber saving</dt><dd class="num">{{ rm(-$o->discount) }}</dd></div>@endif
                        <div class="flex items-baseline justify-between border-t border-line pt-2"><dt class="font-bold">Total</dt><dd class="big text-3xl">{{ rm($o->total) }}</dd></div>
                        @if ($refunds > 0)<div class="flex justify-between font-semibold text-leaf-dark"><dt>Refunded to you</dt><dd class="num">{{ rm($refunds) }}</dd></div>@endif
                    </dl>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        @if (in_array($o->id, $canCancel, true))<x-confirm title="Cancel this order?" text="You are not charged, and the produce goes back on sale." yes="Cancel order" action="cancel({{ $o->id }})">Cancel order</x-confirm>@endif
                        @if ($o->invoice_no)<a class="btn" href="{{ route('buyer.invoice', $o) }}"><x-icon name="receipt" />Invoice</a>@endif
                        @if ($folded ?? false)<button class="btn" wire:click="again({{ $o->id }})"><x-icon name="arrow-counter-clockwise" />Order again</button>@endif
                        <button type="button" class="btn btn-text" x-on:click="$dispatch('ask', { about: 'About {{ $o->number() }}: ' })">Ask about this order</button>
                    </div>
                    @if ($o->stars)<p role="img" class="mt-3 flex items-center gap-1" aria-label="You rated {{ $o->stars }} of 5">@for ($n = 1; $n <= 5; $n++)<x-icon name="star" :fill="$n <= $o->stars" class="size-6 text-leaf" />@endfor</p>
                    @elseif ($o->status->isDelivered())
                        <div role="group" aria-label="Rate this order" class="mt-3 flex items-center"><span class="mr-1">Rate it</span>@for ($n = 1; $n <= 5; $n++)<button class="grid size-11 cursor-pointer place-items-center rounded-md text-leaf hover:bg-tint" wire:click="rate({{ $o->id }}, {{ $n }})" aria-label="{{ $n }} of 5"><x-icon name="star" class="size-7" /></button>@endfor</div>
                    @endif
                </div>
            </div>
