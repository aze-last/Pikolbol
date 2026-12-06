<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pikolbol - Auth</title>
</head>
<body class="min-h-[100dvh] bg-[var(--paper)] text-[var(--ink)] antialiased overflow-x-clip">
    {{ $slot }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @livewireScripts
</body>
</html>