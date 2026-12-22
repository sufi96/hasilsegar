@props(['name', 'role'])
<details class="relative" x-data x-on:click.outside="$el.open = false" x-on:keydown.escape="$el.open = false">
    <summary class="flex min-h-11 items-center gap-2 rounded-md px-2 font-semibold hover:bg-white/10"><x-icon name="user-circle" class="size-7" /><span class="hidden max-w-44 truncate sm:block">{{ $name }}</span><span class="sr-only sm:hidden">Account</span><x-icon name="caret-down" class="size-4" /></summary>
    <div class="menu"><div class="border-b border-line px-2 pb-2"><b class="block">{{ $name }}</b><span class="text-sm text-muted">{{ $role }}</span></div>
        <a href="{{ route('fees') }}" class="flex min-h-11 items-center rounded px-2 hover:bg-tint">Fees and rules</a>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="flex min-h-11 w-full cursor-pointer items-center gap-2 rounded px-2 text-left font-semibold hover:bg-tint"><x-icon name="sign-out" class="size-5" />Log out</button></form></div>
</details>
