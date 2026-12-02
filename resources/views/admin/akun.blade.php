@extends('layouts.app')
@section('judul', 'Akun verifikator dan petugas check-in')
@section('isi')
    <p><a href="/admin">← Admin</a></p>
    <h1>Akun verifikator dan petugas check-in</h1>

    <div class="tabel-bungkus">
        <table class="tabel-kartu">
            <thead>
            <tr><th>Nama</th><th>Username</th><th>Peran</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
            @forelse ($daftarAkun as $akun)
                <tr>
                    <td data-label="Nama">{{ $akun->name }}</td>
                    <td data-label="Username">{{ $akun->username }}</td>
                    <td data-label="Peran">{{ $akun->peran->label() }}</td>
                    <td data-label="Status">{{ $akun->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                    <td class="aksi" data-label="Aksi">
                        <form method="post" action="/admin/akun/{{ $akun->id }}/aktif">
                            @csrf @method('patch')
                            <input type="hidden" name="aktif" value="{{ $akun->aktif ? 0 : 1 }}">
                            <button type="submit" class="{{ $akun->aktif ? 'bahaya' : '' }}">{{ $akun->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                        </form>
                        <form method="post" action="/admin/akun/{{ $akun->id }}/password">
                            @csrf @method('put')
                            <input name="password" type="password" placeholder="Kata sandi baru" minlength="8" required aria-label="Kata sandi baru untuk {{ $akun->username }}">
                            <button type="submit">Ganti</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada akun verifikator atau petugas check-in.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @error('password') <p class="galat">{{ $message }}</p> @enderror

    <h2>Buat akun</h2>
    <form method="post" action="/admin/akun" class="formulir">
        @csrf
        <label>Nama <input name="name" value="{{ old('name') }}" required></label>
        @error('name') <p class="galat">{{ $message }}</p> @enderror
        <label>Username <input name="username" value="{{ old('username') }}" required></label>
        @error('username') <p class="galat">{{ $message }}</p> @enderror
        <label>Peran
            <select name="peran" required>
                @foreach ($pilihanPeran as $peran)
                    <option value="{{ $peran->value }}" @selected(old('peran') === $peran->value)>{{ $peran->label() }}</option>
                @endforeach
            </select>
        </label>
        @error('peran') <p class="galat">{{ $message }}</p> @enderror
        <label>Kata sandi <input name="password" type="password" minlength="8" required></label>
        <button type="submit">Buat akun</button>
    </form>
@endsection
