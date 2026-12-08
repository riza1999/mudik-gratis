<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" href="/img/icon.png" type="image/png" sizes="192x192">
    <link rel="apple-touch-icon" href="/img/apple-touch-icon.png">
    {{-- Pratinjau tautan (WhatsApp dll.) tidak menjalankan JavaScript, jadi harus ada di HTML server --}}
    <meta name="description" content="Pendaftaran mudik gratis Dinas Perhubungan, keberangkatan dari Palangkaraya.">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="Mudik Gratis · Dishub">
    <meta property="og:description" content="Pendaftaran mudik gratis Dinas Perhubungan, keberangkatan dari Palangkaraya.">
    <meta property="og:image" content="{{ asset('og.jpg') }}?v={{ \App\Support\GambarPratinjau::versi() }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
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
