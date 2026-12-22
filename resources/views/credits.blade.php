<x-layouts.public title="Photo credits">
    <h1>Photo credits</h1>
    <p class="mt-3 max-w-xl">All photos are from Wikimedia Commons and free to use. They were cropped and resized. Vegetable photos show the type of crop, not the exact produce of a demo farm.</p>
    <ul class="rows mt-6 max-w-3xl border-t-2 border-ink/70">
        @foreach (config('photos') as $p)<li><a class="link" href="{{ $p['url'] }}" rel="noopener">{{ $p['title'] }}</a><div class="text-sm text-muted">{{ $p['author'] }}, {{ $p['licence'] }}</div></li>@endforeach
    </ul>
    <p class="mt-6 text-sm text-muted">Icons: Phosphor Icons (MIT). Typeface: Archivo (SIL Open Font Licence).</p>
</x-layouts.public>
