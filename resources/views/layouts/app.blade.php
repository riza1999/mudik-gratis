<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Mudik Gratis') · Dishub</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="kepala">
    <a class="merek" href="/">Mudik Gratis</a>
    @auth
        <nav>
            <span class="peran">{{ auth()->user()->name }} · {{ auth()->user()->peran->label() }}</span>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="tautan">Keluar</button>
            </form>
        </nav>
    @endauth
</header>
<main class="isi">
    @if (session('pesan'))
        <p class="pesan" role="status">{{ session('pesan') }}</p>
    @endif
    @yield('isi')
</main>
</body>
</html>
