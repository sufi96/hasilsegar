<div wire:poll.15s>
    <h1>Activity</h1>
    <table class="table mt-6"><thead><tr><th scope="col">When</th><th scope="col">Who</th><th scope="col">What happened</th></tr></thead>
        <tbody>@foreach ($logs as $l)<tr><td class="text-sm text-muted sm:whitespace-nowrap">{{ $l->happened_at->format('D j M, g:i a') }}</td><td class="font-semibold">{{ $l->actor }}</td><td class="{{ $l->warning ? 'font-semibold text-warn' : '' }}">{{ $l->message }}</td></tr>@endforeach</tbody></table>
</div>
