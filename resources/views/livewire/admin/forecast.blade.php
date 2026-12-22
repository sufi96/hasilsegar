<div>
    <div class="flex flex-wrap items-end justify-between gap-4"><div><h1>Demand forecast</h1><p class="mt-1 text-muted">Expected kg for the next six delivery days.</p></div>
        <p class="flex flex-wrap gap-5"><span class="flex items-center gap-2"><i class="size-4 rounded-sm bg-leaf-dark"></i>Subscriptions, sure</span><span class="flex items-center gap-2"><i class="size-4 rounded-sm bg-[#8cc49b]"></i>One-off orders, recent average</span></p></div>
    <div class="mt-8 grid gap-x-12 gap-y-12 md:grid-cols-2 2xl:grid-cols-3">
        @foreach ($rows as $row)
            @php $max = max(1, collect($row['days'])->max(fn ($d) => $d['sure'] + $d['open'])); @endphp
            <section class="border-t-2 border-ink/70 pt-3">
                <div class="flex items-center justify-between gap-2"><x-crop :crop="$row['crop']" /><x-trend :value="$row['trend']" /></div>
                <ol class="mt-4 flex items-end gap-3">
                    @foreach ($days as $i => $day)
                        @php $d = $row['days'][$i]; @endphp
                        <li class="flex-1 text-center"><span class="big text-xl">{{ $d['sure'] + $d['open'] }}</span>
                            <span class="mt-1 flex flex-col gap-0.5" aria-hidden="true"><i class="block rounded-t-sm bg-[#8cc49b]" style="height: {{ round($d['open'] / $max * 100) }}px"></i><i class="block bg-leaf-dark" style="height: {{ round($d['sure'] / $max * 100) }}px"></i></span>
                            <span class="sr-only">kg, {{ $d['sure'] }} from subscriptions</span><span class="mt-1 block text-sm leading-tight text-muted">{{ $day->format('D') }}<br>{{ $day->format('j M') }}</span></li>
                    @endforeach
                </ol>
            </section>
        @endforeach
    </div>
</div>
