@props(['messages', 'admin' => false, 'other' => 'HasilSegar', 'fill' => false])
<div class="{{ $fill ? 'flex h-full flex-col' : '' }}">
    <ol class="flex flex-col gap-4 overflow-y-auto border-b border-line py-4 {{ $fill ? 'min-h-0 flex-1' : 'h-[50vh] min-h-64 border-t' }}" x-data x-init="$el.scrollTop = $el.scrollHeight; new MutationObserver(() => $el.scrollTop = $el.scrollHeight).observe($el, { childList: true })" tabindex="0" aria-label="Messages">
        @forelse ($messages as $m)
            @php $mine = $m->from_admin === $admin; @endphp
            <li wire:key="m{{ $m->id }}" class="max-w-[85%] sm:max-w-md {{ $mine ? 'self-end' : 'self-start' }}">
                <div class="rounded-lg px-4 py-2.5 break-words whitespace-pre-line {{ $mine ? 'rounded-br-none bg-leaf-dark text-white' : 'rounded-bl-none bg-tint' }}">{{ $m->body }}</div>
                <div class="mt-1 text-sm text-muted {{ $mine ? 'text-right' : '' }}">{{ $mine ? 'You' : $other }}, {{ $m->sent_at->format('D j M, g:i a') }}</div>
            </li>
        @empty
            <li class="m-auto max-w-64 text-center text-muted">Ask about an order, a payment or a delivery. We reply here.</li>
        @endforelse
    </ol>
    <form wire:submit="send" class="mt-4 flex gap-2">
        <label for="chat-body" class="sr-only">Message</label>
        <input id="chat-body" wire:model="body" class="field" placeholder="Type a message" autocomplete="off" maxlength="1000" autofocus>
        <button class="btn btn-primary"><x-icon name="paper-plane-right" fill />Send</button>
    </form>
    @error('body')<p class="mt-1 font-semibold text-bad">{{ $message }}</p>@enderror
</div>
