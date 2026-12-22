@props(['run', 'labels', 'farm'])
{{-- Shown in a pop-up on screen. For paper there is a plain copy, because browsers cut pop-ups badly when printing. --}}
<div wire:key="labels{{ $run->id }}" data-print>
<dialog wire:ignore.self x-data x-init="$el.showModal()" x-on:close="$wire.closeLabels()" x-on:click.self="$el.close()" class="modal max-w-5xl" aria-labelledby="labels-title">
    <div class="sticky top-0 z-10 flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-line bg-white px-5 py-3">
        <div class="mr-auto"><h2 id="labels-title">{{ $labels->count() }} QR labels for {{ $run->delivery_date->format('D j M') }}</h2><p class="text-sm text-muted">One for each crate. Prints large, two on an A4 page.</p></div>
        <button type="button" class="btn btn-primary" onclick="print()"><x-icon name="printer" />Print</button><button type="button" class="btn" x-on:click="$root.close()">Close</button></div>
    <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($labels as $l)
            @php $c = $l['crate']; @endphp
            <article class="label"><div class="label-qr">{!! $l['qr'] !!}</div>
                <div class="min-w-0"><div class="label-crop head">{{ $c->crop->name }}</div><div class="label-kg big">{{ $c->kg }} kg</div>
                    <div class="label-text"><b>{{ $c->order->buyer->name }}</b><br>{{ $c->order->number() }}<br>From {{ $farm->name }}<br><b class="font-mono">{{ $c->codeText() }}</b></div></div></article>
        @endforeach
    </div>
</dialog>
<div class="print-sheet" aria-hidden="true">
        @foreach ($labels as $l)
            @php $c = $l['crate']; @endphp
            <article class="label"><div class="label-qr">{!! $l['qr'] !!}</div>
                <div class="min-w-0"><div class="label-crop head">{{ $c->crop->name }}</div><div class="label-kg big">{{ $c->kg }} kg</div>
                    <div class="label-text"><b>{{ $c->order->buyer->name }}</b><br>{{ $c->order->number() }}<br>From {{ $farm->name }}<br><b class="font-mono">{{ $c->codeText() }}</b></div></div></article>
        @endforeach
</div>
</div>
