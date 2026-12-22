@props(['title'])
<x-layouts.public :title="$title">
    <div class="max-w-lg py-8"><h1>{{ $title }}</h1><p class="mt-3 text-lg">{{ $slot }}</p>
    <a href="{{ auth()->check() ? route(auth()->user()->role->homeRoute()) : route('home') }}" class="btn btn-primary mt-6">Go to my home page</a></div>
</x-layouts.public>
