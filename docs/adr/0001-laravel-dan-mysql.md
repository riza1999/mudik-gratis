# 0001: Laravel dan MySQL

## Status

Diterima, 2026-12-02.

## Konteks

Spec meminta satu aplikasi web monolit dengan tampilan dirender server, dibangun dengan Laravel atau Django, di atas PostgreSQL atau MySQL. Mesin pengembang sudah memakai Laravel Herd (PHP 8.4, Composer), dan pengecekan kuota butuh penguncian baris di dalam transaksi.

## Keputusan

- Kerangka kerja: **Laravel** (versi 13) dengan tampilan Blade tanpa langkah build JavaScript.
- Database produksi: **MySQL 8** (InnoDB). Kuota dicek dengan `lockForUpdate()` pada baris rute di dalam transaksi.
- Pengembangan lokal dan tes memakai **SQLite**. Tes memakai SQLite di memori lewat `RefreshDatabase`.
- Simulasi dev/staging boleh memakai MySQL 8.4 dan object storage S3 lewat `compose.yaml`; disk `kk` berpindah ke S3 dengan `KK_DRIVER=s3` (bawaan disk lokal; produksi memakai S3, lihat ADR 0002).
- Tes memakai PHPUnit. Seam HTTP diuji di `tests/Feature`, modul logika murni di `tests/Unit`.
- Jam selalu dibaca lewat `now()`, supaya tes bisa mengatur waktu dengan `travelTo()`.
- Zona waktu aplikasi tetap `Asia/Jakarta` (WIB, zona Palangkaraya), ditulis langsung di `config/app.php`. Jadwal disimpan dan ditampilkan dalam WIB.
- File KK disimpan di disk `kk` (privat, di luar `public/`); tes memalsukannya dengan `Storage::fake('kk')`.
- Pemeriksaan tipe statis memakai Larastan (`composer typecheck`).

## Konsekuensi

- SQLite tidak punya penguncian baris, jadi perilaku pengiriman bersamaan tidak teruji oleh tes otomatis; SQLite tetap menulis secara berurutan sehingga tes tidak memberi hasil palsu soal kuota.
- Perbedaan dialek SQL antara SQLite dan MySQL harus dihindari dengan memakai query builder Eloquent, bukan SQL mentah.
