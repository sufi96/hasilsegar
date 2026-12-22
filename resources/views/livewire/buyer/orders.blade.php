<div @if (! $reporting) wire:poll.10s @endif>
    <h1>My orders</h1>
    <x-flash :$message :$failed :id="$messageId" /><div class="mt-5"></div>
    @foreach ($shortages as $s)<p class="note note-warn mb-3"><x-icon name="warning-circle" /><span>{{ $s->delivery_date->format('D j M') }}: {{ $s->kg }} kg {{ $s->crop->name }} could not be filled. You are not charged for it.</span></p>@endforeach
    @if ($active->isEmpty() && $past->isEmpty())
        <div class="flex flex-col items-start gap-4"><p class="text-lg">You have no orders yet.</p><a href="{{ route('buyer.shop') }}" class="btn btn-primary">Go to shop</a></div>
    @endif
    <div class="space-y-12" x-data>
        @foreach ($active as $o)<section wire:key="o{{ $o->id }}" class="border-t-2 border-ink/70 pt-4">@include('livewire.buyer.order-card')</section>@endforeach
    </div>
    @if ($past->isNotEmpty())
        <h2 class="{{ $active->isEmpty() ? '' : 'mt-14' }} text-3xl">Past orders</h2>
        <div class="mt-3 border-t-2 border-ink/70" x-data>
            @foreach ($past as $o)
                <details wire:key="p{{ $o->id }}" wire:ignore.self class="group border-b border-line" @if ($loop->first && $active->isEmpty()) open @endif>
                    <summary class="flex min-h-16 items-center gap-4 py-2 hover:bg-tint"><x-icon name="caret-right" class="size-5 shrink-0 transition-transform group-open:rotate-90" /><span class="min-w-0 flex-1"><b>{{ $o->delivery_date->format('D j M') }}</b> <span class="text-muted">{{ $o->number() }}</span><span class="block truncate text-sm text-muted">{{ $o->items->map(fn ($i) => $i->crop->name.' '.$i->kg.' kg')->join(', ') }}</span></span>@if ($o->status->value === 'cancelled')<span class="tag tag-warn">Cancelled</span>@endif<span class="num font-semibold">{{ rm($o->total) }}</span></summary>
                    <div class="pt-2 pb-8">@include('livewire.buyer.order-card', ['folded' => true])</div>
                </details>
            @endforeach
        </div>
    @endif
</div>
