<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#FAF7F0">
    <title>{{ $title ?? 'Pikolbol — Sign in' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-[100dvh] bg-[var(--paper)] text-[var(--ink)] antialiased overflow-x-clip font-sans pb-[env(safe-area-inset-bottom)]">
    {{ $slot }}
    @livewireScripts
</body>
</html>
