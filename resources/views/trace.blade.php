<x-layouts.public title="Crate trace" bleed>
    <div class="relative h-56 overflow-hidden bg-leaf-deep text-white sm:h-72"><img src="/img/crops/{{ $item->crop->slug }}.webp" alt="" class="size-full object-cover"><div class="absolute inset-0 bg-linear-to-t from-leaf-deep to-transparent"></div>
        <div class="wrap absolute inset-x-0 bottom-0 pb-5"><h1 class="text-5xl">{{ $item->crop->name }}, {{ $item->kg }} kg</h1><p class="text-white/85">Crate {{ $item->codeText() }}</p></div></div>
    <div class="wrap grid gap-10 pt-8 md:grid-cols-2">
        <section>
            @if ($item->removed_reason)<p class="note note-warn mb-4">This crate was taken out of its order: {{ $item->removed_reason }}.</p>@endif
            <h2 class="text-3xl">Grown by {{ $item->farm->name }}</h2>
            <p class="mt-1 flex items-center gap-2 text-muted"><x-icon name="map-pin" class="size-5" />{{ $item->farm->area }}, Cameron Highlands</p>
            @if ($item->farm->mygap)<p class="mt-2"><span class="tag tag-good">myGAP certified</span></p>@endif
            <dl class="rows mt-4 border-t-2 border-ink/70">
                @foreach (['Planted' => $planted?->date->format('j M Y') ?? 'Not recorded',
                    'Last spraying' => $sprayed ? $sprayed->date->format('j M Y').', '.$sprayed->note.'. Harvested '.(int) $sprayed->date->diffInDays($harvest).' days later (must wait '.$sprayed->safety_days.').' : 'None recorded',
                    'Harvest day' => $harvest->format('j M Y')] as $term => $text)<div class="grid grid-cols-[8rem_1fr] gap-4"><dt class="text-muted">{{ $term }}</dt><dd class="font-semibold">{{ $text }}</dd></div>@endforeach
            </dl>
            <p class="mt-4 text-sm text-muted">This shows where the crate came from and who handled it. It is not a laboratory test for pesticide.</p>
        </section>
        <section><h2 class="text-3xl">Journey</h2>
            <ol class="mt-4 ml-6">
                @foreach (\App\Models\Scan::PLACES as $stage => $place)
                    @php $scan = $item->scans->firstWhere('stage', $stage); @endphp
                    <li class="relative pb-7 pl-9 last:pb-0 border-l-4 {{ $loop->last ? 'border-transparent' : ($item->scans->firstWhere('stage', $stage + 1) ? 'border-leaf' : 'border-line') }}"><span class="absolute top-0 -left-[1.375rem] grid size-10 place-items-center rounded-full {{ $scan ? 'bg-leaf text-white' : 'border-2 border-line bg-white text-muted' }}"><x-icon :name="[1 => 'plant', 'scales', 'warehouse', 'storefront'][$stage]" /></span>
                        <h3>{{ $place }}</h3><div class="{{ $scan ? '' : 'text-muted' }}">{{ $scan ? $scan->scanned_at->format('D j M, g:i a') : 'Not yet' }}</div>@if ($scan?->weight_kg)<div>{{ $scan->weight_kg }} kg, grade {{ $scan->grade }}</div>@endif</li>
                @endforeach
            </ol></section>
    </div>
</x-layouts.public>
