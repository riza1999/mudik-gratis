# Desain: halaman maintenance

**Tujuan:** saat `php artisan down`, pengunjung melihat halaman Mudik Gratis berbahasa Indonesia, bukan halaman 503 bawaan Laravel.

**Bukan tujuan:** perkiraan waktu selesai, hitung mundur, muat ulang otomatis.

**Batasan:** selama down, `composer install` berjalan dan `public/build/` diganti. Halaman tidak boleh memakai Inertia, React, atau aset Vite.

## Pendekatan

- **Blade mandiri `errors/503` dengan CSS di dalamnya (dipilih).** Tidak bergantung pada aset build; bisa di-pre-render dengan `--render`.
- Halaman Inertia seperti `terlalu-banyak`: tampilan seragam, tetapi bergantung pada aset yang sedang diganti.
- HTML statis diatur di web server: tidak ikut `php artisan down`, dan konfigurasi server bertambah.

## Desain

- `resources/views/errors/503.blade.php`: header biru dengan logo `public/img/logo-dishub.png`, judul "Situs sedang dalam pemeliharaan", ajakan mencoba lagi nanti, footer hak cipta.
- `docs/deploy-vm-linux.md`: perintah menjadi `php artisan down --render="errors::503"`.
- Satu tes fitur: saat down, respons 503 berisi halaman ini.

Halaman baru terpakai mulai update setelah yang membawanya ke server, karena `down` dijalankan sebelum `git pull`.
