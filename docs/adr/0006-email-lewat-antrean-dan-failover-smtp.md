# 0006: Email dikirim lewat antrean dengan failover SMTP

## Status

Diterima, 2026-12-17.

## Konteks

Aplikasi akan mengirim notifikasi email ke pendaftar. Sebelumnya aplikasi tidak memakai queue, jadi produksi tidak menjalankan worker. Pengumuman pembagian bis mengirim banyak email sekaligus, dan satu penyedia email bisa gagal atau tidak bisa dihubungi. Alternatif pengiriman yang dipertimbangkan: langsung saat permintaan diproses.

## Keputusan

- Semua email masuk ke **queue database** dan dikirim oleh worker yang dijaga Supervisor.
- Kegagalan email tidak menggagalkan pendaftaran, keputusan verifikator, atau pengumuman. Pengiriman dicoba ulang otomatis, lalu dicatat sebagai gagal.
- Semua penyedia dipakai lewat **SMTP** dan diatur di `.env`, tanpa SDK khusus penyedia.
- Mailer `failover` Laravel mencoba penyedia berurutan: Amazon SES, Resend, lalu Mailgun. Penyedia yang belum dikonfigurasi dilewati. Mailtrap hanya untuk uji coba.

## Konsekuensi

- Produksi wajib menjalankan worker queue. Kalau worker mati, pendaftaran tetap berjalan tetapi email tertahan di antrean.
- Domain pengirim harus diverifikasi (DNS) di setiap penyedia yang dipakai.
- Failover hanya berpindah kalau penyedia menolak atau tidak bisa dihubungi. Email yang sudah diterima penyedia tetapi tidak sampai (mis. bounce) tidak terlacak dari aplikasi.
- Alamat email dan isi pesan diproses pihak ketiga, bisa di luar Indonesia. Dinas perlu memastikan ini sesuai UU PDP.

## Perubahan 2026-12-17

Untuk Mailtrap (tetap hanya untuk uji coba) dipasang SDK `railsware/mailtrap-php` sebagai mailer `mailtrap-sdk`, menggantikan SMTP. Ini pengecualian dari "tanpa SDK khusus penyedia"; Amazon SES, Resend, dan Mailgun tetap lewat SMTP. Kode aplikasi tetap mengirim lewat `Mail` Laravel.
