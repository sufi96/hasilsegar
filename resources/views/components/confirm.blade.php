@props(['title', 'text' => null, 'yes', 'action'])
{{-- A button that asks first, in our own words and style. --}}
<div x-data class="contents">
    <button type="button" {{ $attributes->merge(['class' => 'btn']) }} x-on:click="$refs.ask.showModal()">{{ $slot }}</button>
    <dialog x-ref="ask" wire:ignore.self class="modal max-w-md" x-on:click.self="$el.close()"><div class="p-6"><h2>{{ $title }}</h2>@if ($text)<p class="mt-2">{{ $text }}</p>@endif
        <div class="mt-6 flex flex-wrap gap-3"><button type="button" class="btn btn-primary" wire:click="{{ $action }}" x-on:click="$refs.ask.close()">{{ $yes }}</button><button type="button" class="btn" x-on:click="$refs.ask.close()">Go back</button></div></div></dialog>
</div>
