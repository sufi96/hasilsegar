<div>
    <h1>Payouts</h1>
    <div class="mt-6 grid gap-10 lg:grid-cols-[24rem_minmax(0,1fr)]">
        <div>
            <section class="on-dark rounded-lg bg-leaf-dark p-5 text-white sm:p-6">
                <h2>Next payout</h2><p class="text-white/80">After Saturday's delivery is settled</p>
                <div class="big mt-4 text-6xl">{{ rm($due['net']) }}</div>
                <dl class="mt-5 space-y-1 border-t border-white/25 pt-3"><div class="flex justify-between"><dt>Sales at your price</dt><dd class="num">{{ rm($due['gross']) }}</dd></div><div class="flex justify-between"><dt>Commission, {{ $commission + 0 }}%</dt><dd class="num">{{ rm(-$due['commission']) }}</dd></div><div class="flex justify-between"><dt>Refunds to buyers</dt><dd class="num">{{ rm(-$due['refunds']) }}</dd></div></dl>
            </section>
            @if ($due['net'] < 0)<p class="note note-warn mt-3">Refunds are higher than your sales. The difference comes off your next sales.</p>@endif
        </div>
        <div class="space-y-10">
            <section><h2>Past payouts</h2>
                @if ($payouts->isEmpty())<p class="mt-2 text-muted">No payouts yet.</p>
                @else<table class="table mt-2"><thead><tr><th scope="col">Paid</th><th scope="col" class="num hidden sm:table-cell">Sales</th><th scope="col" class="num hidden sm:table-cell">Commission</th><th scope="col" class="num">Refunds</th><th scope="col" class="num">Received</th></tr></thead>
                    <tbody>@foreach ($payouts as $p)<tr><td>{{ $p->paid_on->format('j M Y') }}</td><td class="num hidden sm:table-cell">{{ rm($p->gross) }}</td><td class="num hidden sm:table-cell">{{ rm(-$p->commission) }}</td><td class="num">{{ rm(-$p->refunds) }}</td><td class="num font-bold">{{ rm($p->net) }}</td></tr>@endforeach</tbody></table>@endif</section>
            <section><h2>Sales and refunds</h2>
                @if ($entries->isEmpty())<p class="mt-2 text-muted">Your sales appear here the day after delivery.</p>
                @else<table class="table mt-2"><thead><tr><th scope="col">Item</th><th scope="col">Buyer</th><th scope="col" class="num">You receive</th></tr></thead>
                    <tbody>@foreach ($entries as $e)<tr><td class="font-semibold">{{ $e->type === 'refund' ? 'Refund: ' : '' }}{{ $e->item->crop->name }}, {{ $e->item->kg }} kg</td><td>{{ $e->item->order->buyer->name }}<div class="text-sm text-muted">{{ $e->item->order->delivery_date->format('D j M') }}</div></td><td class="num {{ $e->type === 'refund' ? 'text-bad' : '' }}">{{ rm($e->gross - $e->commission - $e->refund) }}</td></tr>@endforeach</tbody></table>@endif</section>
        </div>
    </div>
</div>
