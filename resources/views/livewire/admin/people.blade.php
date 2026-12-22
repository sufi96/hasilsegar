<div>
    <h1>Farms and buyers</h1>
    <x-flash :$message :$failed :id="$messageId" /><div class="mt-5"></div>
    <div class="space-y-14">
        <section><h2>Farms</h2>
            <table class="table mt-2"><thead><tr><th scope="col">Farm</th><th scope="col" class="hidden md:table-cell">Phone</th><th scope="col" class="num hidden sm:table-cell">Records</th><th scope="col" class="num hidden sm:table-cell">Rating</th><th scope="col">Status</th></tr></thead>
                <tbody>@foreach ($farms as $r)<tr wire:key="f{{ $r['farm']->id }}"><td><b>{{ $r['farm']->name }}</b><div class="text-sm text-muted">{{ $r['farm']->area }}{{ $r['farm']->mygap ? ', myGAP' : '' }}</div></td><td class="hidden md:table-cell">{{ $r['farm']->user->phone }}</td><td class="num hidden sm:table-cell {{ $r['records'] < 75 ? 'font-semibold text-warn' : '' }}">{{ $r['records'] }}%</td><td class="num hidden sm:table-cell">{{ $r['rating'] ?? '-' }}</td>
                    <td>@if ($r['farm']->verified_at)<span class="flex items-center gap-1.5 text-leaf-dark"><x-icon name="check-circle" fill class="size-5" />Verified</span>@else<x-confirm class="btn btn-primary" :title="'Verify '.$r['farm']->name.'?'" text="Only do this after the farm visit is done and the seller agreement is signed. Buyers can then see its produce." yes="Verify and put on sale" action="verify({{ $r['farm']->id }})">Verify farm</x-confirm>@endif</td></tr>@endforeach</tbody></table></section>
        <section><h2>Business buyers</h2>
            <table class="table mt-2"><thead><tr><th scope="col">Business</th><th scope="col" class="hidden md:table-cell">Phone</th><th scope="col" class="hidden sm:table-cell">Subscribed</th><th scope="col" class="num">Commission</th><th scope="col" class="num">Deliveries</th></tr></thead>
                <tbody>@foreach ($buyers as $r)<tr><td><b>{{ $r['buyer']->name }}</b><div class="text-sm text-muted">{{ $r['buyer']->type }}, {{ \App\Models\Buyer::AREAS[$r['buyer']->area] }}</div></td><td class="hidden md:table-cell">{{ $r['buyer']->user->phone }}</td><td class="hidden sm:table-cell">{{ $r['buyer']->subscriptions_count ? $r['months'].' months' : 'No' }}</td><td class="num">{{ $r['rate'] + 0 }}%</td><td class="num">{{ $r['buyer']->past_deliveries }}</td></tr>@endforeach</tbody></table></section>
        <section class="grid gap-10 lg:grid-cols-2"><div><h2>Logistics and admin accounts</h2>
                <ul class="rows mt-2 border-t-2 border-ink/70">@foreach ($staff as $u)<li><b>{{ $u->name }}</b><div class="text-sm text-muted">{{ $u->role->label() }}, {{ $u->email }}</div></li>@endforeach</ul></div>
            <form wire:submit="createStaff" class="panel space-y-5"><h2>Create an account</h2>
                <x-input label="Name" model="name" autocomplete="off" /><x-input label="Email" model="email" type="email" autocomplete="off" />
                <x-input label="Account type" model="role"><option value="logistics">Logistics partner</option><option value="admin">HasilSegar admin</option></x-input>
                <x-input label="Password" model="password" type="password" autocomplete="new-password" hint="At least 8 characters." />
                <button class="btn btn-primary">Create account</button></form></section>
    </div>
</div>
