@props(['label' => 'Password', 'hint' => null, 'autocomplete' => 'current-password'])
<div x-data="{ show: false }">
    <label for="password" class="block font-semibold">{{ $label }}@if ($hint) <span class="text-sm font-normal text-muted">{{ $hint }}</span>@endif</label>
    <div class="relative mt-1.5"><input id="password" name="password" type="password" x-bind:type="show ? 'text' : 'password'" required autocomplete="{{ $autocomplete }}" class="field pr-20" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
        <button type="button" class="absolute inset-y-0 right-0 min-w-16 cursor-pointer rounded-r-md px-3 font-semibold text-leaf-dark underline underline-offset-4" x-on:click="show = !show" x-text="show ? 'Hide' : 'Show'" x-bind:aria-pressed="show" aria-label="Show password">Show</button></div>
    @error('password')<p id="password-error" class="mt-1 font-semibold text-bad">{{ $message }}</p>@enderror
</div>
