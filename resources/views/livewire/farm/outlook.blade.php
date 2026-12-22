<div>
    <h1>Expected demand</h1>
    <p class="mt-2 text-muted">How many kg buyers may order from your farm on the next six delivery days.</p>
    <div class="mt-8 space-y-10">
    @forelse ($rows as $row)
        <section class="grid gap-x-8 gap-y-4 border-t-2 border-ink/70 pt-4 md:grid-cols-[14rem_1fr]">
            <div><x-crop :crop="$row['crop']" /><div class="mt-3"><x-trend :value="$row['trend']" /></div>@if ($row['trend'] > 10)<p class="mt-2 text-sm">Demand is rising. Think about planting more.</p>@endif</div>
            <dl class="grid grid-cols-3 gap-4 sm:grid-cols-6">
                @foreach ($days as $i => $day)<div><dt class="text-sm text-muted">{{ $day->format('D j M') }}</dt><dd class="big mt-1 text-4xl">{{ $row['days'][$i]['total'] }}<span class="text-lg"> kg</span></dd>@if ($row['days'][$i]['sure'])<dd class="mt-1 text-sm font-semibold text-leaf">{{ $row['days'][$i]['sure'] }} kg sure</dd>@endif</div>@endforeach
            </dl>
        </section>
    @empty
        <p class="text-lg">Add your produce first, then you can see its demand here.</p>
    @endforelse
    </div>
    <p class="mt-8 text-sm text-muted">"Sure" is from subscriptions that chose your farm. The rest is an estimate from recent orders.</p>
</div>
