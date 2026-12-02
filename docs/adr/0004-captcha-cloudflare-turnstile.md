# 0004: Captcha memakai Cloudflare Turnstile

## Status

Diterima, 2026-12-02. Menggantikan captcha gambar buatan sendiri.

## Konteks

Captcha gambar angka (GD) mudah dibaca mesin dan merepotkan pendaftar di ponsel. Formulir perlu perlindungan dari pengiriman otomatis yang lebih kuat tanpa dirawat sendiri.

## Keputusan

- Formulir pendaftaran dan kirim ulang memakai widget Cloudflare Turnstile; token diperiksa di server lewat `siteverify`.
- Gagal tertutup: kalau `siteverify` tidak bisa dihubungi, lewat batas waktu (5 detik), atau menolak konfigurasi kita, pengiriman ditolak dengan pesan coba lagi dan dicatat di log.
- Server hanya mengirim secret key dan token ke Cloudflare, tidak mengirim isian formulir maupun alamat IP pendaftar.
- Pernyataan persetujuan PDP di formulir menyebut Cloudflare, karena browser pendaftar berhubungan langsung dengannya.

## Konsekuensi

- Ada ketergantungan pada pihak ketiga: gangguan Cloudflare menghentikan pengiriman formulir. Jalan darurat: `CAPTCHA_AKTIF=false` (batas pengiriman tetap berlaku).
- Alamat IP dan informasi browser pendaftar diproses Cloudflare, bisa di luar Indonesia. Dinas perlu memastikan ini sesuai UU PDP dan ketentuan Komdigi untuk aplikasi pemerintah.
- Server harus bisa menghubungi `challenges.cloudflare.com`, dan pendaftar perlu JavaScript.
- Produksi butuh site key dan secret key sendiri di `.env`; kunci uji di `.env.example` selalu meloloskan.
