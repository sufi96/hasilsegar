@props(['amount', 'per' => 'kg', 'about' => false])
@php [$ringgit, $sen] = explode('.', number_format((float) $amount, 2)); @endphp
<span {{ $attributes->class('price') }}><span class="sr-only">{{ $about ? 'About ' : '' }}RM{{ $ringgit }}.{{ $sen }}{{ $per ? " per $per" : '' }}</span><span class="cur" aria-hidden="true">RM</span><span aria-hidden="true">{{ $ringgit }}</span>@unless ($about)<span class="sen" aria-hidden="true">{{ $sen }}</span>@endunless @if ($per)<span class="per" aria-hidden="true">/{{ $per }}</span>@endif</span>
