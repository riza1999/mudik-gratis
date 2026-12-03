<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.tsx'])
    <x-inertia::head>
        <title>Mudik Gratis · Dishub</title>
    </x-inertia::head>
</head>
<body>
    <noscript><p>Aktifkan JavaScript untuk memakai aplikasi ini.</p></noscript>
    <x-inertia::app />
</body>
</html>
