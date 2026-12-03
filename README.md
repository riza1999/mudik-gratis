# Mudik Gratis

Aplikasi web pendaftaran mudik gratis Dinas Perhubungan Provinsi Kalimantan Tengah. Istilah domain ada di [CONTEXT.md](CONTEXT.md), keputusan teknis di [docs/adr/](docs/adr/).

## Tampilan

Halaman ada di `resources/js/pages` (Inertia + React, ADR 0005). Blade hanya dipakai untuk kerangka Inertia (`resources/views/inertia.blade.php`) dan PDF manifest (`resources/views/manifest/pdf.blade.php`). Pemindai QR memakai `public/js/jsQR.js`, yang dimuat saat kamera pertama dibuka.

## Kebutuhan

- PHP 8.3 atau lebih baru dan Composer
- Node 20.19 atau 22.12 ke atas, beserta npm (untuk pengembangan dan build saja)
- MySQL

## Setup

Salin `.env.example` menjadi `.env`, isi koneksi database, lalu:

```bash
composer setup
```

Perintah itu memasang dependensi PHP, membuat kunci aplikasi, menjalankan migrasi, memasang paket Node, dan membangun aset. Akun admin pertama dibuat dengan `php artisan admin:buat`.

## Pengembangan

Jalankan keduanya di terminal terpisah:

```bash
composer dev
```

```bash
npm run dev
```

## Pemeriksaan

```bash
composer test
```

```bash
composer typecheck
```

```bash
npm run typecheck
```

```bash
npm run build
```

Tes tidak memerlukan aset hasil build.

## Deploy

Aset dibangun saat deploy atau di CI (`npm ci && npm run build`), lalu `public/build` ikut dipasang. Server produksi tidak menjalankan Node.

Produksi wajib HTTPS: kamera pindai QR membutuhkannya, dan data halaman petugas di riwayat browser hanya terenkripsi di HTTPS (atau localhost).

APP_KEY mengenkripsi file KK (ADR 0002): cadangkan dan jangan diganti.
