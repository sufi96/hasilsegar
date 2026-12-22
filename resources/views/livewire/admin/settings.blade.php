<div>
    <h1>Settings</h1><p class="mt-1 text-muted">These are the business plan figures. Changes apply to new orders only.</p>
    <x-flash :$message :$failed :id="$messageId" /><div class="mt-5"></div>
    <form wire:submit="save">
        @foreach ($groups as $heading => $fields)<section class="grid gap-x-10 gap-y-4 border-t-2 border-ink/70 py-6 lg:grid-cols-[16rem_minmax(0,40rem)]"><h2>{{ $heading }}</h2><div class="grid items-end gap-5 sm:grid-cols-2">@foreach ($fields as $key => $label)<x-input :$label model="values.{{ $key }}" type="number" inputmode="decimal" step="any" min="0" />@endforeach</div></section>@endforeach
        <button class="btn btn-primary btn-big">Save settings</button>
    </form>
</div>
