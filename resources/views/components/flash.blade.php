@props(['message', 'failed' => false, 'id' => 0])
{{-- Floats over the page so it is seen wherever the person has scrolled. Problems stay until closed. --}}
<div role="status" aria-live="polite" class="pointer-events-none fixed inset-x-3 top-3 z-50 mx-auto max-w-lg">
    @if ($message)
        <div wire:key="flash{{ $id }}" x-data="{ show: true }" x-show="show" @unless ($failed) x-init="setTimeout(() => show = false, 6000)" @endunless
            class="pointer-events-auto flex items-start gap-3 rounded-md py-1.5 pr-1.5 pl-4 font-semibold text-white shadow-xl {{ $failed ? 'bg-bad' : 'bg-ink' }}">
            <x-icon :name="$failed ? 'warning-circle' : 'check-circle'" fill class="mt-2.5 size-6 shrink-0 {{ $failed ? '' : 'text-price' }}" /><p class="flex-1 self-center py-2">{{ $message }}</p>
            <button type="button" class="grid size-11 shrink-0 cursor-pointer place-items-center rounded hover:bg-white/15" x-on:click="show = false" aria-label="Close message"><x-icon name="x" class="size-5" /></button></div>
    @endif
</div>
