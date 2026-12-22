@props(['id', 'label', 'min' => 1, 'max' => 9999])
{{-- Big minus and plus buttons; the number can also be typed. --}}
@php $step = $min >= 10 ? 5 : 1; $button = 'grid w-11 shrink-0 cursor-pointer place-items-center hover:bg-tint disabled:cursor-not-allowed disabled:opacity-40'; @endphp
<div class="flex h-12 overflow-hidden rounded-md border-2 border-[#7f8d83] bg-white focus-within:border-leaf" x-data="{ nudge(by) { const i = $refs.n; i.value = Math.min({{ $max }}, Math.max({{ $min }}, (parseInt(i.value) || 0) + by)); i.dispatchEvent(new Event('input', { bubbles: true })); i.dispatchEvent(new Event('change', { bubbles: true })); } }">
    <button type="button" class="{{ $button }}" x-on:click="nudge(-{{ $step }})" aria-label="Less {{ $label }}"><x-icon name="minus" class="size-5" /></button>
    <label for="{{ $id }}" class="sr-only">Kilograms of {{ $label }}</label>
    <input id="{{ $id }}" x-ref="n" type="number" inputmode="numeric" min="{{ $min }}" max="{{ $max }}" {{ $attributes }} class="w-11 [appearance:textfield] text-right font-bold tabular-nums outline-none [&::-webkit-inner-spin-button]:appearance-none"><span class="grid place-items-center pr-1 pl-1 text-muted">kg</span>
    <button type="button" class="{{ $button }}" x-on:click="nudge({{ $step }})" aria-label="More {{ $label }}"><x-icon name="plus" class="size-5" /></button>
</div>
