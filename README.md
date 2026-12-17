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

## Antrean dan email

Notifikasi email masuk ke antrean database (ADR 0006). Email baru terkirim kalau worker berjalan, jadi jalankan di terminal ketiga:

```bash
php artisan queue:work
```

Worker memuat kode dan `.env` sekali saat start, jadi mulai ulang setelah mengubah keduanya. Job yang gagal terus dicatat di tabel `failed_jobs` (`php artisan queue:failed`) dan dibuang setelah 30 hari.

Pilihan `MAIL_MAILER` di lokal:

- `log` (bawaan): isi email ditulis ke `storage/logs/laravel.log`, tidak ada yang terkirim.
- `mailtrap-sdk`: dikirim lewat Mailtrap. Isi `MAILTRAP_API_KEY`. Untuk sandbox (email tidak sampai ke penerima), isi `MAILTRAP_HOST=sandbox.api.mailtrap.io` dan `MAILTRAP_SANDBOX_ID`.

Uji token Mailtrap tanpa worker:

```bash
php artisan email:uji alamat@tujuan
```

Produksi memakai `MAIL_MAILER=failover` (Amazon SES, Resend, lalu Mailgun). Pemasangannya ada di [docs/deploy-vm-linux.md](docs/deploy-vm-linux.md).

## Simulasi dev/staging (OrbStack atau Docker)

`compose.yaml` menjalankan MySQL 8.4 dan object storage S3 (SeaweedFS, bucket `mudik-gratis`). Port hanya dibuka di `127.0.0.1`.

```bash
docker compose up -d --wait
```

Di `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=mudik_gratis
DB_USERNAME=mudik
DB_PASSWORD=mudik-lokal

KK_DRIVER=s3
AWS_ENDPOINT=http://127.0.0.1:8333
AWS_ACCESS_KEY_ID=mudik
AWS_SECRET_ACCESS_KEY=mudik-lokal-secret
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=mudik-gratis
AWS_USE_PATH_STYLE_ENDPOINT=true
```

Isi data dummy (**menghapus seluruh isi database**; ditolak di `APP_ENV=production`):

```bash
php artisan migrate:fresh --seed --seeder=DataDummySeeder
```

Akun uji dan kata sandinya ada di `database/seeders/DataDummySeeder.php`.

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

### File KK di S3

Produksi menyimpan file KK di bucket S3:

```
KK_DRIVER=s3
AWS_BUCKET=<nama bucket>
AWS_DEFAULT_REGION=<region bucket>
AWS_ACCESS_KEY_ID=<kosongkan kalau server memakai IAM role>
AWS_SECRET_ACCESS_KEY=<kosongkan kalau server memakai IAM role>
AWS_ENDPOINT=<kosong untuk AWS S3; isi untuk penyedia S3-compatible lain>
AWS_USE_PATH_STYLE_ENDPOINT=false
```

Syarat bucket:

- Semua akses publik diblokir.
- Versioning mati, dan tidak ada replikasi atau cadangan yang menyimpan file yang sudah dihapus (retensi data pribadi).
- Kredensial aplikasi cukup `s3:GetObject`, `s3:PutObject`, `s3:DeleteObject` pada `<bucket>/kk/*`, dan `s3:ListBucket` pada bucket.
