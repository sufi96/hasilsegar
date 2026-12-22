@props(['label', 'model', 'type' => 'text', 'hint' => null])
@php $id = 'f-'.str_replace('.', '-', $model); @endphp
<div>
    <label for="{{ $id }}" class="block font-semibold">{{ $label }}</label>
    @if ($hint)<p id="{{ $id }}-hint" class="text-sm text-muted">{{ $hint }}</p>@endif
    <div class="mt-1.5">
    @if ($slot->isNotEmpty())
        <select id="{{ $id }}" wire:model{{ $attributes->has('live') ? '.live' : '' }}="{{ $model }}" @error($model) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror class="field" {{ $attributes->except('live') }}>{{ $slot }}</select>
    @else
        <input id="{{ $id }}" type="{{ $type }}" wire:model{{ $attributes->has('live') ? '.live.debounce.400ms' : '' }}="{{ $model }}" @error($model) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror class="field" {{ $attributes->except('live') }}>
    @endif
    </div>
    @error($model)<p id="{{ $id }}-error" class="mt-1 font-semibold text-bad">{{ $message }}</p>@enderror
</div>
