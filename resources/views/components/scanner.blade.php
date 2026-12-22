@props(['submit', 'auto' => false])
{{-- The camera fills in the code. With "auto" it also saves straight away. --}}
<div x-data="crateScanner(@js($auto ? $submit : null))">
    <button type="button" class="btn btn-big w-full" x-on:click="toggle()"><x-icon name="qr-code" class="size-7" /><span x-text="on ? 'Stop camera' : 'Scan with camera'">Scan with camera</span></button>
    <div x-show="on" x-cloak wire:ignore class="mt-3"><video x-ref="video" class="aspect-4/3 w-full rounded-md bg-ink object-cover" muted playsinline></video></div>
    <p x-show="problem" x-text="problem" x-cloak class="mt-2 font-semibold text-bad" role="alert"></p>
    <label for="code" class="mt-4 block font-semibold">Or type the crate code</label>
    <input id="code" wire:model="code" class="field mt-1.5 text-lg tracking-wide uppercase" autocomplete="off" autocapitalize="characters" placeholder="ABCDE-23456">
</div>
