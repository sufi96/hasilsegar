@props(['title' => null])
@php
    $user = auth()->user();
    $role = $user->role;
    $menu = \App\Support\Menu::for($role);
    $clock = app(\App\Support\BusinessClock::class);
    $current = (string) request()->route('page');
    $isAdmin = $role === \App\Enums\Role::Admin;
    $member = in_array($role, [\App\Enums\Role::Farm, \App\Enums\Role::Buyer], true);
    $account = $user->farm?->name ?? $user->buyer?->name ?? $user->name;
    $url = fn ($page) => $page === '' ? route($role->homeRoute()) : route($role->value.'.page', $page);
    $cart = $user->buyer?->cartItems()->count() ?? 0;
@endphp
<x-layouts.base :title="$title">
    <div class="{{ $isAdmin ? 'lg:grid lg:min-h-screen lg:grid-cols-[15rem_minmax(0,1fr)]' : '' }}" x-data="{ cart: {{ $cart }} }" x-on:cart-changed.window="cart = $event.detail.count">
        @if ($isAdmin)
            <aside class="on-dark hidden bg-leaf-deep text-white lg:block">
                <div class="sticky top-0 flex h-screen flex-col p-4">
                    <x-logo :href="route($role->homeRoute())" />
                    <nav aria-label="Main" class="mt-6 grid gap-1">
                        @foreach ($menu as $page => $item)
                            <a href="{{ $url($page) }}" @if ($current === $page) aria-current="page" @endif class="flex min-h-11 items-center gap-3 rounded-md px-3 font-semibold {{ $current === $page ? 'bg-white text-ink' : 'text-white/85 hover:bg-white/10' }}"><x-icon :name="$item['icon']" :fill="$current === $page" class="size-6" />{{ $item['label'] }}</a>
                        @endforeach
                    </nav>
                    <form method="POST" action="{{ route('logout') }}" class="mt-auto border-t border-white/20 pt-3">@csrf<div class="px-3 text-sm text-white/75">{{ $account }}</div><button class="flex min-h-11 w-full cursor-pointer items-center gap-3 rounded-md px-3 font-semibold hover:bg-white/10"><x-icon name="sign-out" />Log out</button></form>
                </div>
            </aside>
        @endif
        <div class="min-w-0">
            <header class="on-dark bg-leaf-deep text-white {{ $isAdmin ? 'lg:hidden' : '' }}">
                <div class="wrap flex items-center gap-4 py-2">
                    <x-logo :href="route($role->homeRoute())" />
                    @if ($member)
                        <nav aria-label="Main" class="ml-4 hidden self-stretch md:flex">
                            @foreach ($menu as $page => $item)
                                <a href="{{ $url($page) }}" @if ($current === $page) aria-current="page" @endif class="-mb-2 flex min-h-11 items-center gap-2 border-b-4 px-3 font-semibold {{ $current === $page ? 'border-price' : 'border-transparent text-white/85 hover:text-white' }}">{{ $item['label'] }}@if ($page === 'cart')<span class="count" x-show="cart" x-text="cart" x-cloak></span>@endif</a>
                            @endforeach
                        </nav>
                    @endif
                    <div class="ml-auto flex items-center gap-1">
                        @unless ($isAdmin)<livewire:inbox />@endunless
                        <x-account :name="$account" :role="$role->label()" />
                    </div>
                </div>
                @if ($isAdmin)
                    <nav aria-label="Main (small screen)" class="flex overflow-x-auto px-2">@foreach ($menu as $page => $item)<a href="{{ $url($page) }}" @if ($current === $page) aria-current="page" @endif class="flex min-h-11 shrink-0 items-center border-b-4 px-3 font-semibold {{ $current === $page ? 'border-price' : 'border-transparent text-white/85' }}">{{ $item['label'] }}</a>@endforeach</nav>
                @endif
            </header>
            @if ($clock->isMoved())<p class="bg-ink px-4 py-1.5 text-center text-sm font-semibold text-white">Demo time: {{ $clock->now()->format('D j M, g:i a') }}</p>@endif
            <main id="main" class="wrap pt-6 sm:pt-8 {{ $member ? 'pb-32 md:pb-16' : 'pb-16' }} {{ $isAdmin ? 'lg:mx-0 lg:max-w-none lg:px-10' : '' }}">{{ $slot }}</main>
        </div>
        @if ($member)
            <nav aria-label="Main (phone)" class="fixed inset-x-0 bottom-0 z-30 flex border-t-2 border-ink/15 bg-white pb-[env(safe-area-inset-bottom)] md:hidden">
                @foreach ($menu as $page => $item)
                    <a href="{{ $url($page) }}" @if ($current === $page) aria-current="page" @endif class="relative flex min-h-16 min-w-0 flex-1 flex-col items-center justify-center gap-0.5 text-xs font-semibold {{ $current === $page ? 'text-leaf' : 'text-muted' }}">
                        <x-icon :name="$item['icon']" :fill="$current === $page" class="size-7" /><span class="max-w-full truncate">{{ $item['short'] ?? $item['label'] }}</span>
                        @if ($page === 'cart')<span class="count absolute top-1 left-1/2 ml-2" x-show="cart" x-text="cart" x-cloak></span>@endif</a>
                @endforeach
            </nav>
        @endif
    </div>
</x-layouts.base>
