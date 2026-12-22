@props(['photo' => 'farm-raja'])
<div class="mx-auto grid max-w-6xl gap-12 lg:grid-cols-[minmax(0,28rem)_minmax(0,1fr)]"><div>{{ $slot }}</div>
    <img src="/img/{{ $photo }}.webp" alt="" class="hidden h-full max-h-[38rem] w-full rounded-lg object-cover lg:block"></div>
