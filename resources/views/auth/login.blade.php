@extends('layouts.app')
@section('judul', 'Masuk')
@section('isi')
    <h1>Masuk</h1>
    <form method="post" action="/login" class="formulir">
        @csrf
        <label>Username
            <input name="username" value="{{ old('username') }}" autocomplete="username" required autofocus>
        </label>
        @error('username') <p class="galat">{{ $message }}</p> @enderror
        <label>Kata sandi
            <input name="password" type="password" autocomplete="current-password" required>
        </label>
        <button type="submit">Masuk</button>
    </form>
@endsection
