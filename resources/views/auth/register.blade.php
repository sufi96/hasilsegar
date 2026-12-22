@php $as = old('as', $as); @endphp
<x-layouts.public title="Register">
    <div class="mx-auto grid max-w-6xl gap-12 lg:grid-cols-[minmax(0,42rem)_minmax(0,1fr)]" x-data="{ as: @js($as) }">
        <div>
            <h1>Create your account</h1>
            <form method="POST" action="{{ route('register') }}" class="mt-5">
                @csrf
                <fieldset><legend class="sr-only">What do you want to do?</legend>
                    <div class="grid grid-cols-2 rounded-lg bg-tint p-1">
                        @foreach (['buyer' => ['Buy produce', 'storefront'], 'farm' => ['Sell produce', 'plant']] as $value => [$text, $icon])
                            <label class="flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-md font-semibold has-checked:bg-leaf-dark has-checked:text-white has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-ink"><input type="radio" name="as" value="{{ $value }}" x-model="as" class="sr-only" @checked($as === $value)><x-icon :name="$icon" />{{ $text }}</label>
                        @endforeach
                    </div>
                </fieldset>
                <div class="mt-6 grid gap-x-5 gap-y-4 sm:grid-cols-2">
                    <x-field name="business" label="Business or farm name" autocomplete="organization" />
                    <x-field name="name" label="Your name" autocomplete="name" />
                    <fieldset class="contents" x-bind:disabled="as !== 'buyer'" @disabled($as !== 'buyer')>
                        <div x-show="as === 'buyer'" @style(['display: none' => $as !== 'buyer'])><x-field name="type" label="Type of business" :options="array_combine(\App\Models\Buyer::TYPES, \App\Models\Buyer::TYPES)" /></div>
                        <div x-show="as === 'buyer'" @style(['display: none' => $as !== 'buyer'])><x-field name="buyer_area" label="Delivery area" :options="\App\Models\Buyer::AREAS" /></div>
                        <div x-show="as === 'buyer'" @style(['display: none' => $as !== 'buyer']) class="sm:col-span-2"><x-field name="address" label="Delivery address" autocomplete="street-address" /></div>
                    </fieldset>
                    <fieldset class="contents" x-bind:disabled="as !== 'farm'" @disabled($as !== 'farm')>
                        <div x-show="as === 'farm'" @style(['display: none' => $as !== 'farm'])><x-field name="farm_area" label="Farm area" :options="array_combine(\App\Models\Farm::AREAS, \App\Models\Farm::AREAS)" /></div>
                        <label x-show="as === 'farm'" @style(['display: none' => $as !== 'farm']) class="flex min-h-11 items-center gap-3 sm:self-end"><input type="checkbox" name="mygap" value="1" @checked(old('mygap')) class="check">We have a myGAP certificate</label>
                    </fieldset>
                    <div><x-field name="phone" label="Phone number" type="tel" autocomplete="tel" placeholder="012-345 6789" />@error('phone_key')<p class="mt-1 font-semibold text-bad">{{ $message }}</p>@enderror</div>
                    <x-password hint="8 or more characters" autocomplete="new-password" />
                    <div class="sm:col-span-2"><x-field name="email" label="Email (optional)" type="email" autocomplete="email" :required="false" /></div>
                </div>
                <div class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-3"><button class="btn btn-primary btn-big max-sm:w-full">Create account</button><p>Have an account? <a class="link" href="{{ route('login') }}">Log in</a></p></div>
                <p class="mt-4 text-sm text-muted" x-show="as === 'buyer'" @style(['display: none' => $as !== 'buyer'])>We deliver to Shah Alam and Petaling Jaya. You log in with your phone number.</p>
                <p class="mt-4 text-sm text-muted" x-show="as === 'farm'" @style(['display: none' => $as !== 'farm'])>Next, we visit your farm and sign a seller agreement. Then buyers can see your produce. You log in with your phone number.</p>
            </form>
        </div>
        <div class="relative hidden lg:block"><img src="/img/crops/tomato.webp" alt="" class="absolute inset-0 size-full rounded-lg object-cover" x-show="as === 'buyer'" @style(['display: none' => $as !== 'buyer'])><img src="/img/farm-raja.webp" alt="" class="absolute inset-0 size-full rounded-lg object-cover" x-show="as === 'farm'" @style(['display: none' => $as !== 'farm'])></div>
    </div>
</x-layouts.public>
