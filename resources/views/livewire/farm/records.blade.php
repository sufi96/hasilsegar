<div>
    <h1>Farm records</h1>
    <x-flash :$message :$failed :id="$messageId" /><div class="mt-5"></div>
    <div class="grid gap-10 lg:grid-cols-[24rem_minmax(0,1fr)]">
        <section class="panel self-start">
            <h2>What did you do today?</h2><p class="text-muted">{{ $today->format('l j M') }}</p>
            <div class="mt-4 grid grid-cols-2 gap-2">
                @foreach (['tanam', 'baja', 'racun', 'lain'] as $t)
                    <button class="flex min-h-20 cursor-pointer flex-col items-center justify-center gap-1 rounded-md border-2 font-semibold {{ $type === $t ? 'border-leaf-dark bg-leaf-dark text-white' : 'border-ink/25 bg-white hover:border-ink' }}" wire:click="choose('{{ $t }}')" aria-pressed="{{ $type === $t ? 'true' : 'false' }}"><x-icon :name="\App\Services\FarmDiary::ICONS[$t]" class="size-8" />{{ \App\Services\FarmDiary::TYPES[$t] }}</button>
                @endforeach
            </div>
            @if ($type)
                <form wire:submit="save" class="mt-5 space-y-5">
                    <x-input label="Crop" model="cropId"><option value="">Choose one</option>@foreach ($crops as $crop)<option value="{{ $crop->id }}">{{ $crop->name }}</option>@endforeach</x-input>
                    <x-input :label="$type === 'racun' ? 'Product name' : 'Note'" model="note" maxlength="200" />
                    @if ($type === 'racun')<x-input label="Days to wait before harvest" model="safetyDays" type="number" inputmode="numeric" min="1" max="90" hint="It is on the product label. We stop selling this crop until then." />@endif
                    <button class="btn btn-primary btn-big w-full">Save record</button>
                </form>
            @endif
        </section>
        <section>
            <div class="flex flex-wrap items-baseline justify-between gap-2"><h2>History</h2><span class="font-semibold {{ $complete >= 75 ? 'text-leaf-dark' : 'text-warn' }}">{{ $complete }}% complete</span></div>
            <p class="text-muted">Buyers see planting and spraying dates when they scan a crate. Harvests are added for you at Brinchang.</p>
            <ul class="rows mt-3 border-t-2 border-ink/70">
                @forelse ($records as $r)
                    <li class="grid grid-cols-[4rem_1fr] gap-3 sm:grid-cols-[5rem_1fr]"><time datetime="{{ $r->date->toDateString() }}" class="head"><span class="block text-2xl">{{ $r->date->format('j') }}</span><span class="block text-muted">{{ $r->date->format('M Y') }}</span></time>
                        <div class="flex gap-3"><x-icon :name="\App\Services\FarmDiary::ICONS[$r->type]" class="mt-0.5 size-6 shrink-0 {{ $r->type === 'racun' ? 'text-warn' : 'text-leaf' }}" /><div><b>{{ \App\Services\FarmDiary::TYPES[$r->type] }}, {{ $r->crop->name }}</b><div>{{ $r->note }}</div>@if ($r->safety_days)<div class="text-sm font-semibold text-warn">Wait {{ $r->safety_days }} days before harvest</div>@endif</div></div></li>
                @empty
                    <li>No records yet. Start with when you planted each crop.</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
