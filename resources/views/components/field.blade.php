@props(['name', 'label', 'type' => 'text', 'hint' => null, 'options' => null, 'required' => true])
@php $described = trim(($hint ? "$name-hint " : '').($errors->has($name) ? "$name-error" : '')); @endphp
<div>
    <label for="{{ $name }}" class="block font-semibold">{{ $label }}</label>
    @if ($hint)<p id="{{ $name }}-hint" class="text-sm text-muted">{{ $hint }}</p>@endif
    <div class="mt-1.5">
    @if ($options)
        <select id="{{ $name }}" name="{{ $name }}" @required($required) class="field" @if ($described) aria-describedby="{{ $described }}" @endif @error($name) aria-invalid="true" @enderror>
            <option value="">Choose one</option>
            @foreach ($options as $value => $text)<option value="{{ $value }}" @selected(old($name) === (string) $value)>{{ $text }}</option>@endforeach
        </select>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @required($required) value="{{ old($name) }}"
            @if ($described) aria-describedby="{{ $described }}" @endif @error($name) aria-invalid="true" @enderror {{ $attributes->class('field') }}>
    @endif
    </div>
    @error($name)<p id="{{ $name }}-error" class="mt-1 font-semibold text-bad">{{ $message }}</p>@enderror
</div>
