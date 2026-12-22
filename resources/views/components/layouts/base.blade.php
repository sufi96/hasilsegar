@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}HasilSegar</title>
    <link rel="icon" href="/logo.svg" type="image/svg+xml">
    <meta name="theme-color" content="#0b3019">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/icon-192.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    
</head>
<body>
    <a href="#main" class="btn sr-only focus:not-sr-only focus:absolute focus:z-50 focus:m-2">Skip to content</a>
    {{ $slot }}
    @livewireScripts
    
</body>
</html>
