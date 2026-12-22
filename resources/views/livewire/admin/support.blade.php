<div wire:poll.5s>
    <h1>Support</h1>
    <x-flash :$message :$failed :id="$messageId" /><div class="mt-5"></div>
    <section><h2>Problem reports</h2>
        @if ($complaints->isEmpty())<p class="mt-2 border-t-2 border-ink/70 pt-3 text-muted">No problem reports.</p>
        @else
            <ul class="rows mt-2 border-t-2 border-ink/70">
                @foreach ($complaints as $c)
                    <li class="flex flex-wrap items-center gap-4" wire:key="c{{ $c->id }}">
                        @if ($c->photo_path)<a href="{{ route('complaint.photo', $c) }}" target="_blank" class="shrink-0"><img src="{{ route('complaint.photo', $c) }}" alt="Photo from the buyer" class="size-24 rounded-md object-cover"></a>@else<span class="grid size-24 shrink-0 place-items-center rounded-md bg-tint text-sm text-muted">No photo</span>@endif
                        <div class="min-w-52 flex-1"><b class="text-lg">{{ $c->reason }}</b><div>{{ $c->item->crop->name }}, {{ $c->item->kg }} kg from {{ $c->item->farm->name }}</div><div class="text-sm text-muted">{{ $c->item->order->buyer->name }}, {{ $c->item->order->number() }}</div>@if ($c->note)<p class="mt-1">"{{ $c->note }}"</p>@endif</div>
                        @if ($c->status === 'open')<div class="flex flex-wrap gap-2"><x-confirm class="btn btn-primary" :title="'Refund '.rm($c->amount).'?'" :text="'The buyer gets the money back, and it comes off the next payout of '.$c->item->farm->name.'.'" yes="Approve refund" action="decide({{ $c->id }}, true)">Refund {{ rm($c->amount) }}</x-confirm><x-confirm title="Reject this report?" text="The buyer is told in chat and gets no refund." yes="Reject report" action="decide({{ $c->id }}, false)">Reject</x-confirm></div>
                        @else<span class="tag {{ $c->status === 'refunded' ? 'tag-good' : '' }}">{{ $c->status === 'refunded' ? 'Refunded '.rm($c->amount) : 'Rejected' }}</span>@endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
    <section class="mt-12"><h2>Chats</h2>
        <div class="mt-2 grid border-t-2 border-ink/70 md:grid-cols-[18rem_minmax(0,1fr)]">
            <ul class="md:border-r md:border-line">
                @forelse ($threads as $t)<li wire:key="t{{ $t->id }}" class="border-b border-line"><button class="flex min-h-14 w-full cursor-pointer items-center justify-between gap-2 px-3 text-left font-semibold {{ $threadId === $t->id ? 'bg-leaf-dark text-white' : 'hover:bg-tint' }}" wire:click="open({{ $t->id }})" aria-pressed="{{ $threadId === $t->id ? 'true' : 'false' }}"><span>{{ $t->farm?->name ?? $t->buyer?->name ?? $t->name }}<span class="block text-sm font-normal {{ $threadId === $t->id ? 'text-white/80' : 'text-muted' }}">{{ $t->role->label() }}</span></span>@if (($unread[$t->id] ?? 0) && $threadId !== $t->id)<span class="count">{{ $unread[$t->id] }}</span>@endif</button></li>
                @empty<li class="p-3 text-muted">No chats yet.</li>@endforelse
            </ul>
            <div class="pt-4 md:pl-8">@if ($threadId)@php $who = $threads->firstWhere('id', $threadId); $name = $who->farm?->name ?? $who->buyer?->name ?? $who->name; @endphp<div wire:key="thread{{ $threadId }}"><h3 class="mb-3">{{ $name }}</h3><x-chat-thread :$messages admin :other="$name" /></div>@elseif ($threads->isNotEmpty())<p class="text-muted">Choose a chat to read and reply.</p>@endif</div>
        </div></section>
</div>
