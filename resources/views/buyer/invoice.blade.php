<x-layouts.base :title="$order->invoice_no">
    <main id="main" class="mx-auto max-w-3xl p-4 sm:p-8">
        <div class="mb-6 flex justify-between print:hidden"><a class="btn btn-text" href="{{ route('buyer.page', 'orders') }}">Back to my orders</a><button class="btn btn-primary" onclick="print()"><x-icon name="printer" />Print</button></div>
        <div class="flex items-start justify-between gap-4 border-b-4 border-leaf-dark pb-5"><div><h1>Tax invoice</h1><p class="mt-1 text-lg">{{ $order->invoice_no }}</p></div><div class="flex items-center gap-2"><x-mark :dark="false" class="size-11" /><div><b class="head block text-xl">HasilSegar</b><span class="text-sm">Shah Alam, Selangor</span></div></div></div>
        <dl class="mt-5 grid gap-5 sm:grid-cols-2"><div><dt class="text-sm text-muted">Bill to</dt><dd><b>{{ $order->buyer->name }}</b><br>{{ $order->buyer->address }}</dd></div><div><dt class="text-sm text-muted">Order {{ $order->number() }}</dt><dd>Delivered {{ $order->delivered_at->format('j M Y') }}<br>Paid by {{ \App\Models\Order::PAY_METHODS[$order->pay_method] }}</dd></div></dl>
        <table class="table mt-6">
            <thead><tr><th scope="col">Item</th><th scope="col" class="num">Kg</th><th scope="col" class="num">Per kg</th><th scope="col" class="num">Amount</th></tr></thead>
            <tbody>
                @foreach ($order->crates as $c)<tr><td><b>{{ $c->crop->name }}</b><div class="text-sm text-muted">{{ $c->farm->name }}</div></td><td class="num">{{ $c->kg }}</td><td class="num">{{ rm($c->price) }}</td><td class="num">{{ rm($c->value()) }}</td></tr>@endforeach
                @if ($order->discount > 0)<tr><td colspan="3">Loyal subscriber saving</td><td class="num">{{ rm(-$order->discount) }}</td></tr>@endif
                <tr><td colspan="3">Delivery</td><td class="num">{{ rm($order->fee) }}</td></tr>
                <tr class="sum"><td colspan="3">Total</td><td class="num big text-3xl">{{ rm($order->total) }}</td></tr>
            </tbody>
        </table>
        <p class="mt-8 text-sm text-muted">Sample invoice from a proof of concept. Payment is simulated.</p>
    </main>
</x-layouts.base>
