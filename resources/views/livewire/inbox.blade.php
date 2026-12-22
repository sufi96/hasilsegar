<div class="flex items-center" @if ($panel === 'chat') wire:poll.5s @else wire:poll.20s @endif>
    @foreach ([['chat', 'Help', 'chat-circle-text', $newChats], ['updates', 'Updates', 'bell', $newNotices]] as [$key, $label, $icon, $new])
        <button type="button" wire:click="open('{{ $key }}')" class="relative flex min-h-11 min-w-11 cursor-pointer items-center justify-center gap-1.5 rounded-md px-2 font-semibold hover:bg-white/10" aria-haspopup="dialog"><x-icon :name="$icon" class="size-7" /><span class="max-lg:sr-only">{{ $label }}</span>@if ($new)<span class="count absolute top-0 right-0 lg:static"><span class="sr-only">, </span>{{ $new }}<span class="sr-only"> new</span></span>@endif</button>
    @endforeach
    @if ($panel)
        <dialog wire:key="{{ $panel }}" wire:ignore.self x-data x-init="$el.showModal()" x-on:close="$wire.close()" x-on:click.self="$el.close()" class="drawer" aria-labelledby="drawer-title">
            <div class="flex h-full flex-col">
                <div class="flex items-center justify-between border-b border-line px-5 py-3"><h2 id="drawer-title">{{ $panel === 'chat' ? 'Chat with HasilSegar' : 'Updates' }}</h2><button type="button" class="grid size-11 cursor-pointer place-items-center rounded-md hover:bg-tint" x-on:click="$root.close()" aria-label="Close"><x-icon name="x" /></button></div>
                @if ($panel === 'chat')
                    <div class="min-h-0 flex-1 px-5 pb-5"><x-chat-thread :$messages fill /></div>
                @else
                    <ul class="rows min-h-0 flex-1 overflow-y-auto px-5">
                        @forelse ($notices as $n)<li class="flex gap-3"><span class="mt-2 size-2.5 shrink-0 rounded-full {{ $n->read_at ? '' : 'bg-leaf' }}"></span><div class="{{ $n->read_at ? '' : 'font-semibold' }}">{{ $n->body }}<div class="text-sm font-normal text-muted">{{ $n->sent_at->format('D j M, g:i a') }}</div></div></li>
                        @empty<li>No updates yet. Order and delivery news appears here.</li>@endforelse
                    </ul>
                    <p class="border-t border-line px-5 py-3 text-sm text-muted">In the full product these also go to your WhatsApp. Here, sending is simulated.</p>
                @endif
            </div>
        </dialog>
    @endif
</div>
