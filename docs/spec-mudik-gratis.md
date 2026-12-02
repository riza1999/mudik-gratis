## Masalah

Dinas Perhubungan mengadakan program mudik gratis dari Palangkaraya ke empat kota. Pendaftaran, verifikasi KK, pembagian bis, dan check-in hari keberangkatan masih manual. Akibatnya kuota sulit dipantau, satu KK bisa mendaftar berkali-kali, pendaftar tidak tahu status atau nomor bisnya, dan petugas di lapangan bekerja dari daftar kertas yang mudah tertinggal dari perubahan terakhir.

## Solusi

Satu aplikasi web responsif (monolit, mis. Laravel atau Django, dengan PostgreSQL/MySQL) yang menangani seluruh siklus satu **program**:

1. Pendaftar tanpa akun mengisi formulir dan mendapat **kode pendaftaran** untuk cek status.
2. Verifikator memeriksa file KK lalu menerima atau menolak dengan alasan.
3. Admin menutup pendaftaran, membuat **pembagian** bis, menyesuaikannya, lalu **mengumumkan**.
4. Petugas check-in menandai kehadiran penumpang per bis pada hari keberangkatan.

Istilah mengikuti `CONTEXT.md`.

## User stories

**Pendaftar**
1. Sebagai pendaftar, saya ingin mendaftar tanpa membuat akun, supaya prosesnya cepat.
2. Sebagai pendaftar, saya ingin memilih salah satu dari empat rute (Pangkalan Bun, Sampit, Buntok, Kuala Kurun), supaya saya diantar ke kota tujuan.
3. Sebagai pendaftar, saya ingin mengisi nomor KK, nama saya, nomor WhatsApp, dan 1 sampai 5 penumpang (nama dan NIK), supaya seluruh keluarga terdaftar sekaligus.
4. Sebagai pendaftar, saya ingin mengunggah satu file KK (JPG/PNG/PDF, maksimal 5 MB, dikompres di browser), supaya verifikator bisa mencocokkan penumpang.
5. Sebagai pendaftar, saya ingin melihat dan menyetujui pernyataan pemrosesan data sesuai UU PDP sebelum mengirim.
6. Sebagai pendaftar, saya ingin melihat rute yang penuh ditandai penuh dan tidak bisa dipilih, supaya saya tidak mendaftar sia-sia.
7. Sebagai pendaftar, saya ingin menerima kode pendaftaran setelah mengirim, supaya bisa mengecek status.
8. Sebagai pendaftar, saya ingin melihat status (menunggu, diterima, ditolak beserta alasan, dibatalkan) di halaman status.
9. Sebagai pendaftar yang ditolak, saya ingin memperbaiki data dan mengirim ulang selama pendaftaran buka.
10. Sebagai pendaftar, saya ingin membatalkan pendaftaran selama pendaftaran buka, supaya kursi bisa dipakai orang lain.
11. Sebagai pendaftar, setelah pembagian diumumkan, saya ingin melihat nomor bis dan QR berisi kode pendaftaran di halaman status.

**Verifikator**
12. Sebagai verifikator, saya ingin melihat antrean pendaftaran berstatus menunggu beserta file KK-nya.
13. Sebagai verifikator, saya ingin menerima pendaftaran setelah mencocokkan penumpang dan domisili di KK.
14. Sebagai verifikator, saya ingin menolak dengan alasan wajib (pilihan standar plus teks bebas), supaya pendaftar tahu apa yang harus diperbaiki.
15. Sebagai verifikator, saya ingin mengoreksi usia penumpang kalau hasil hitung dari NIK salah.

**Admin**
16. Sebagai admin, saya ingin mengatur program aktif: nama, jadwal buka/tutup, dan satu tanggal keberangkatan.
17. Sebagai admin, saya ingin menutup pendaftaran secara manual sebelum jadwal.
18. Sebagai admin, saya ingin mengatur bis dan kapasitasnya per rute; sistem menolak pengurangan di bawah kursi yang sudah diterima dan menyebut selisihnya.
19. Sebagai admin, saya ingin melihat dasbor per rute: jumlah pendaftar, menunggu, diterima, ditolak, dan kuota tersisa.
20. Sebagai admin, saya ingin membuat pembagian bis otomatis setelah tidak ada pendaftaran menunggu.
21. Sebagai admin, saya ingin mengulang pembagian dan memindahkan keluarga antar-bis secara manual sebelum mengumumkan.
22. Sebagai admin, saya ingin mengumumkan pembagian, supaya nomor bis tampil di halaman status.
23. Sebagai admin, saya ingin mengekspor manifest ke Excel dan PDF per rute dan per bis.
24. Sebagai admin, saya ingin membuka tautan wa.me ke nomor pendaftar untuk menghubungi mereka.
25. Sebagai admin, saya ingin melihat log aksi admin dan verifikator (siapa, kapan, apa).
26. Sebagai admin, saya ingin mengarsipkan program lama dalam mode hanya-baca tanpa file KK.

**Petugas check-in**
27. Sebagai petugas, saya ingin memilih bis lalu melihat daftar penumpangnya (nama, usia, NIK disamarkan sebagian).
28. Sebagai petugas, saya ingin mencari dengan nama atau kode pendaftaran, termasuk dengan memindai QR.
29. Sebagai petugas, saya ingin menandai penumpang hadir atau tidak hadir satu per satu, atau "hadir semua" per keluarga.
30. Sebagai petugas, saya ingin mencetak PDF manifest per bis sebagai cadangan kalau internet bermasalah.

## Keputusan implementasi

**Peran dan akses**
- Tiga peran berlogin: admin, verifikator, petugas check-in. Pendaftar tidak berlogin; akses status lewat kode pendaftaran.
- File KK disimpan terenkripsi di luar folder publik dan hanya bisa diunduh oleh admin dan verifikator lewat sesi login.
- Petugas check-in tidak melihat file KK; NIK ditampilkan sebagian tersamar.
- Semua aksi admin dan verifikator dicatat di log audit yang hanya terlihat admin.

**Program dan siklus**
- Hanya satu program aktif. Pendaftaran buka/tutup mengikuti jadwal, ditambah tombol tutup manual.
- Data pribadi dihapus atau dianonimkan 90 hari setelah tanggal keberangkatan program.

**Pendaftaran**
- Satu nomor KK hanya boleh punya satu pendaftaran aktif (menunggu atau diterima) dalam satu program. NIK tidak dicek dobel antar-pendaftaran.
- Sistem tidak memeriksa domisili atau kecocokan penumpang dengan KK; itu tugas verifikator.
- Captcha dan pembatasan pengiriman berulang per alamat IP. Skala yang diasumsikan: ratusan sampai kurang dari seribu pendaftaran per program.

**Kuota**
- Kuota rute = total kapasitas semua bis di rute itu.
- Kursi terpakai sebuah pendaftaran = jumlah penumpang dikurangi balita.
- Pendaftaran menunggu dan diterima mengurangi kuota; ditolak dan dibatalkan mengembalikannya. Kirim ulang setelah ditolak memakai kuota lagi dan ditolak kalau rute sudah penuh.
- Pengecekan kuota dan penyimpanan pendaftaran dilakukan dalam satu transaksi supaya dua pengirim bersamaan tidak melampaui kuota.
- Tidak ada daftar tunggu.

**Modul usia dari NIK** (modul logika murni)
- Masukan: NIK 16 digit dan tanggal keberangkatan. Keluaran: usia dalam tahun, atau galat kalau NIK tidak valid.
- Digit 7-12 adalah DDMMYY. Untuk perempuan, DD ditambah 40; nilai DD > 40 dikurangi 40.
- Abad: kalau YY lebih besar dari dua digit tahun tanggal keberangkatan, tahun = 19YY; selain itu 20YY.
- Tanggal yang tidak ada (mis. 31 Februari) dianggap tidak valid.
- Usia hasil hitung bisa dikoreksi verifikator; nilai koreksi yang dipakai untuk balita dan manifest.

**Modul pembagian bis** (modul logika murni)
- Masukan: daftar bis per rute (kapasitas) dan daftar pendaftaran diterima (kursi terpakai). Keluaran: penempatan pendaftaran ke bis, plus daftar pendaftaran yang tidak muat.
- Diurutkan dari kursi terpakai terbesar; bis diisi satu per satu sampai penuh. Satu pendaftaran tidak pernah dipecah ke dua bis. Urutan stabil untuk ukuran sama (mis. menurut waktu daftar) supaya hasilnya deterministik.
- Kalau ada pendaftaran yang tidak muat di bis mana pun karena sisa kursi terpecah, sistem menampilkannya ke admin untuk dipindahkan manual atau ditambah bis.
- Pembagian diblokir selama masih ada pendaftaran menunggu di rute itu.
- Setelah diumumkan, nomor bis tampil di halaman status.

**Hari keberangkatan**
- Semua rute berangkat pada satu tanggal yang sama. Jam dan titik kumpul per rute menyusul (lihat Di luar cakupan).
- Status kehadiran per penumpang: belum, hadir, tidak hadir. Kursi yang tidak hadir dibiarkan kosong; tidak ada penumpang dadakan di aplikasi.
- Aplikasi hanya online; PDF manifest per bis dicetak sebagai cadangan.

## Keputusan pengujian

Tes yang baik menguji perilaku yang terlihat dari luar, bukan detail implementasi.

**Seam utama: antarmuka HTTP.** Aplikasi diuji dari luar lewat request HTTP dengan database uji, penyimpanan file palsu, dan jam palsu (untuk jadwal buka/tutup dan tanggal keberangkatan). Skenario inti yang harus lulus dari ujung ke ujung:
daftar → verifikator menerima → admin menutup pendaftaran → buat pembagian → umumkan → petugas check-in.
Termasuk: kuota penuh, KK dobel, tolak lalu kirim ulang, pembatalan, pengurangan kapasitas yang diblokir, pembagian yang diblokir saat masih ada yang menunggu, dan hak akses per peran (mis. petugas tidak bisa mengunduh KK).

**Seam kedua: dua modul logika murni**, diuji langsung karena banyak kasus tepi:
- Usia dari NIK: laki-laki/perempuan, batas abad, ulang tahun tepat di tanggal keberangkatan, balita tepat 2 tahun, tanggal tidak valid, NIK bukan 16 digit.
- Pembagian bis: semua muat pas, keluarga terbesar lebih dulu, keluarga tidak dipecah, sisa kursi terpecah sehingga ada yang tidak muat, hasil deterministik.

## Di luar cakupan

- Pesan WhatsApp otomatis (hanya tautan wa.me).
- Daftar tunggu.
- OCR file KK dan pengecekan domisili otomatis.
- Mode offline untuk check-in.
- Penumpang dadakan di hari keberangkatan.
- Jam dan titik kumpul per rute (tahap lanjutan).
- Lebih dari satu program aktif bersamaan.

## Catatan lain

- Ikuti ketentuan Kominfo/Komdigi untuk aplikasi pemerintah kalau ada.
- Kerangka kerja (Laravel atau Django) belum dipilih; putuskan di tiket pertama dan catat sebagai ADR di `docs/adr/`.
