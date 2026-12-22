<x-layouts.public title="Log in">
    <x-auth-shell>
        <h1>Log in</h1>
        <p class="mt-2 text-muted">Farms, businesses, logistics and admin all log in here.</p>
        <form method="POST" action="{{ route('login') }}" class="mt-5 space-y-4">
            @csrf
            <x-field name="login" label="Email or phone number" autocomplete="username" />
            <x-password />
            <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="remember" value="1" class="check">Keep me logged in</label>
            <button class="btn btn-primary btn-big w-full">Log in</button>
        </form>
        <p class="mt-4">New here? <a class="link" href="{{ route('register') }}">Create an account</a></p>
        @if (config('app.demo'))
            <section class="mt-6 border-t-2 border-ink/70 pt-4">
                <h2 class="text-lg">Demo mode</h2><p class="text-sm text-muted">Open a demo account with one tap.</p>
                <div class="mt-2">
                    @foreach (['farm' => 'plant', 'buyer' => 'storefront', 'logistics' => 'truck', 'admin' => 'chart-bar'] as $key => $icon)
                        @php $role = \App\Enums\Role::from($key); @endphp
                        <form method="POST" action="{{ route('demo.login', $role) }}" class="border-b border-line last:border-0">@csrf<button class="flex min-h-12 w-full cursor-pointer items-center gap-3 px-1 text-left font-semibold hover:bg-tint"><x-icon :name="$icon" class="size-6 text-leaf" />{{ $role->label() }}<x-icon name="arrow-right" class="ml-auto size-5" /></button></form>
                    @endforeach
                </div>
            </section>
        @endif
    </x-auth-shell>
</x-layouts.public>
