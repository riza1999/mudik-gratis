{{-- Tampil saat `php artisan down`. Harus mandiri: selama update, aset Vite dan vendor/ sedang diganti. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <title>Sedang pemeliharaan · Mudik Gratis</title>
    <style>
        /* Warna disalin dari resources/css/app.css. */
        :root { --biru: oklch(0.3704 0.1548 265.82); }
        * { box-sizing: border-box; margin: 0; }
        body {
            display: flex;
            flex-direction: column;
            min-height: 100dvh;
            background: oklch(0.975 0.004 265);
            color: oklch(0.22 0.03 265);
            font-family: ui-sans-serif, system-ui, sans-serif;
            line-height: 1.5;
        }
        .lebar { width: 100%; max-width: 48rem; margin: 0 auto; padding: 0 1rem; }
        header { background: var(--biru); color: #fff; padding: 0.75rem 0; }
        header .lebar { display: flex; align-items: center; gap: 0.75rem; }
        header img { height: 2.5rem; width: auto; padding: 0.375rem; box-sizing: content-box; background: #fff; border-radius: 0.375rem; }
        header strong { display: block; font-size: 1.125rem; line-height: 1.25; }
        header small { display: block; font-size: 0.75rem; line-height: 1.25; }
        main.lebar { flex: 1; padding-top: 1.5rem; padding-bottom: 1.5rem; }
        h1 { font-size: 1.5rem; line-height: 1.3; margin-bottom: 0.75rem; }
        footer { border-top: 1px solid oklch(0.9 0.01 265); color: oklch(0.46 0.025 265); padding: 1rem; text-align: center; font-size: 0.875rem; }
    </style>
</head>
<body>
    <header>
        <div class="lebar">
            <img src="/img/logo-dishub.png" alt="" width="118" height="40">
            <span>
                <strong>Mudik Gratis</strong>
                <small>Dinas Perhubungan Provinsi Kalimantan Tengah</small>
            </span>
        </div>
    </header>

    <main class="lebar">
        <h1>Situs sedang dalam pemeliharaan</h1>
        <p>Silakan coba lagi beberapa saat lagi.</p>
    </main>

    <footer>© {{ now()->year }} Dinas Perhubungan Provinsi Kalimantan Tengah</footer>
</body>
</html>
