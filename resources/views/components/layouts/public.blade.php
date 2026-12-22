@props(['title' => null, 'bleed' => false])
<x-layouts.base :title="$title">
    <div class="flex min-h-dvh flex-col">
        <header class="on-dark bg-leaf-deep text-white">
            <div class="wrap flex items-center gap-6 py-2">
                <x-logo :href="route('home')" />
                <nav aria-label="Main" class="ml-auto flex items-center gap-6">
                    <a href="{{ route('how') }}" class="hidden min-h-11 items-center font-semibold underline-offset-4 hover:underline sm:flex">How it works</a>
                    <a href="{{ route('fees') }}" class="hidden min-h-11 items-center font-semibold underline-offset-4 hover:underline sm:flex">Fees and rules</a>
                    @auth<a href="{{ route(auth()->user()->role->homeRoute()) }}" class="btn border-white">My account</a>
                    @else
                        <a href="{{ route('register') }}" class="hidden min-h-11 items-center font-semibold underline-offset-4 hover:underline sm:flex">Register</a>
                        <a href="{{ route('login') }}" class="btn border-white">Log in</a>
                    @endauth
                </nav>
            </div>
        </header>
        <main id="main" class="flex-1 {{ $bleed ? '' : 'wrap py-8 sm:py-10' }}">{{ $slot }}</main>
        <footer class="{{ $bleed ? 'mt-12' : '' }} bg-tint">
            <div class="wrap flex flex-wrap items-center gap-x-6 py-2 text-sm text-muted">
                <a href="{{ route('how') }}" class="flex min-h-11 items-center underline underline-offset-4">How it works</a>
                <a href="{{ route('fees') }}" class="flex min-h-11 items-center underline underline-offset-4">Fees and rules</a>
                <a href="{{ route('credits') }}" class="flex min-h-11 items-center underline underline-offset-4">Photo credits</a>
                <p class="py-2 lg:ml-auto">Proof of concept. Demo farms, buyers and prices are made up.</p>
            </div>
        </footer>
    </div>
</x-layouts.base>
