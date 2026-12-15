## Pernyataan Masalah

Dinas Perhubungan mengadakan program mudik gratis dari Palangkaraya ke Pangkalan Bun, Sampit, Buntok, dan Kuala Kurun. Pendaftaran, verifikasi KK, pembagian bis, dan check-in pada hari keberangkatan masih dikerjakan manual. Akibatnya:

- Kuota per rute sulit dipantau dan bisa terlampaui.
- Satu KK bisa mendaftar lebih dari sekali.
- Pendaftar tidak tahu apakah pendaftarannya diterima, kenapa ditolak, atau naik bis nomor berapa.
- Verifikator dan admin tidak punya catatan siapa memutuskan apa.
- Petugas lapangan bekerja dari daftar kertas yang mudah tertinggal dari perubahan terakhir.
- Dokumen KK berisi data pribadi beredar tanpa kontrol akses.

## Solusi

Satu aplikasi web responsif yang menangani seluruh siklus satu **program** mudik gratis:

1. **Pendaftar** tanpa akun mengisi formulir **pendaftaran** untuk satu **rute**, mencantumkan sampai lima **penumpang**, mengunggah KK, dan mendapat **kode pendaftaran** untuk mengecek status.
2. **Verifikator** memeriksa KK lalu menerima atau menolak dengan alasan. Pendaftar yang ditolak bisa memperbaiki dan mengirim ulang selama pendaftaran masih buka.
3. **Admin** mengatur program, bis, dan kuota; menutup pendaftaran; membuat **pembagian** bis; menyesuaikannya; lalu **mengumumkan**. Setelah diumumkan, nomor bis tampil di halaman status.
4. **Petugas check-in** memilih bis pada hari keberangkatan dan menandai kehadiran setiap penumpang.

Istilah mengikuti `CONTEXT.md`.

## User Stories

**Pendaftar: mendaftar**

1. Sebagai pendaftar, saya ingin mendaftar tanpa membuat akun, supaya prosesnya cepat dan tidak perlu mengingat kata sandi.
2. Sebagai pendaftar, saya ingin melihat nama program, jadwal pendaftaran, dan tanggal keberangkatan di halaman depan, supaya saya tahu kapan harus mendaftar dan kapan berangkat.
3. Sebagai pendaftar, saya ingin melihat pesan bahwa pendaftaran belum dibuka atau sudah ditutup, supaya saya tidak mengisi formulir sia-sia.
4. Sebagai pendaftar, saya ingin memilih salah satu dari empat rute, supaya saya diantar ke kota tujuan.
5. Sebagai pendaftar, saya ingin melihat sisa kuota dan jumlah orang menunggu verifikasi di setiap rute, supaya saya tahu peluang saya.
6. Sebagai pendaftar, saya ingin rute yang penuh ditandai penuh dan tidak bisa dipilih, supaya saya tidak mendaftar ke rute yang tidak punya kursi.
7. Sebagai pendaftar, saya ingin rute yang tadinya penuh bisa dipilih lagi ketika ada kursi yang kembali, supaya saya masih punya kesempatan.
8. Sebagai pendaftar, saya ingin mengisi nomor KK, nama saya, dan nomor WhatsApp, supaya petugas bisa mengenali dan menghubungi saya.
9. Sebagai pendaftar, saya ingin menambahkan 1 sampai 5 penumpang dengan nama dan NIK, supaya seluruh keluarga terdaftar dalam satu pendaftaran.
10. Sebagai pendaftar, saya ingin diberi tahu saat NIK yang saya isi tidak valid (bukan 16 digit atau tanggal lahirnya tidak masuk akal), supaya saya bisa membetulkannya sebelum mengirim.
11. Sebagai pendaftar, saya ingin tahu bahwa balita di bawah 2 tahun tidak memakai kursi tetapi tetap dihitung dalam batas 5 penumpang, supaya saya mendaftarkan keluarga dengan benar.
12. Sebagai pendaftar, saya ingin mengunggah satu file KK berformat JPG, PNG, atau PDF sampai 5 MB, supaya verifikator bisa mencocokkan penumpang.
13. Sebagai pendaftar dengan foto KK berukuran besar, saya ingin foto itu dikompres otomatis di browser, supaya unggahan tetap berhasil dengan koneksi lambat.
14. Sebagai pendaftar, saya ingin membaca dan menyetujui pernyataan pemrosesan data pribadi sesuai UU PDP sebelum mengirim, supaya saya tahu bagaimana data saya dipakai.
15. Sebagai pendaftar, saya ingin menyelesaikan captcha, supaya formulir terlindungi dari pengiriman otomatis.
16. Sebagai pendaftar, saya ingin ditolak dengan pesan jelas kalau nomor KK saya sudah punya pendaftaran aktif, supaya saya tidak membuat pendaftaran ganda.
17. Sebagai pendaftar, saya ingin menerima kode pendaftaran setelah mengirim, supaya saya bisa mengecek status nanti.
18. Sebagai pendaftar, saya ingin diberi tahu kalau kuota rute habis tepat saat saya mengirim, supaya saya tahu pendaftaran saya tidak tersimpan.
19. Sebagai pendaftar yang memakai ponsel, saya ingin formulir nyaman dipakai di layar kecil, supaya saya tidak perlu komputer.

**Pendaftar: setelah mendaftar**

20. Sebagai pendaftar, saya ingin membuka halaman status dengan kode pendaftaran, supaya saya tahu perkembangan pendaftaran saya.
21. Sebagai pendaftar, saya ingin melihat status menunggu, diterima, atau ditolak, supaya saya tahu apa yang harus dilakukan.
22. Sebagai pendaftar yang ditolak, saya ingin melihat alasan penolakan, supaya saya tahu apa yang perlu diperbaiki.
23. Sebagai pendaftar yang ditolak, saya ingin memperbaiki data atau mengganti file KK lalu mengirim ulang selama pendaftaran buka, supaya saya tidak perlu mendaftar dari awal.
24. Sebagai pendaftar, saya ingin diperingatkan bahwa pendaftaran yang sudah dikirim tidak bisa dibatalkan, supaya saya memeriksa data sebelum mengirim.
25. Sebagai pendaftar yang diterima, saya ingin melihat bahwa nomor bis akan diumumkan nanti, supaya saya tidak bingung kenapa nomor bis belum ada.
26. Sebagai pendaftar, setelah pembagian diumumkan, saya ingin melihat nomor bis di halaman status, supaya saya tahu harus naik bis yang mana.
27. Sebagai pendaftar, saya ingin melihat QR berisi kode pendaftaran di halaman status, supaya petugas bisa menemukan data saya dengan cepat saat check-in.
28. Sebagai pendaftar, saya ingin melihat daftar penumpang saya beserta usia yang dihitung, supaya saya bisa memastikan datanya benar.

**Verifikator**

29. Sebagai verifikator, saya ingin masuk dengan akun saya sendiri, supaya tindakan saya tercatat atas nama saya.
30. Sebagai verifikator, saya ingin melihat antrean pendaftaran berstatus menunggu per rute, mulai dari yang paling lama, supaya pendaftar yang lebih dulu diproses lebih dulu.
31. Sebagai verifikator, saya ingin melihat file KK di samping data penumpang, supaya saya bisa mencocokkan nama, NIK, dan domisili.
32. Sebagai verifikator, saya ingin menerima pendaftaran dengan satu tombol, supaya verifikasi cepat.
33. Sebagai verifikator, saya ingin menolak dengan memilih alasan standar dan menambahkan teks bebas, supaya pendaftar mendapat penjelasan yang konsisten tetapi tetap spesifik.
34. Sebagai verifikator, saya tidak ingin bisa menolak tanpa alasan, supaya pendaftar selalu tahu kenapa ditolak.
35. Sebagai verifikator, saya ingin mengoreksi usia penumpang kalau hasil hitung dari NIK salah, supaya status balita dan manifest akurat.
36. Sebagai verifikator, saya ingin melihat pendaftaran yang dikirim ulang setelah ditolak masuk antrean lagi, supaya perbaikannya ikut diperiksa.
37. Sebagai verifikator, saya ingin mencari pendaftaran lewat kode, nomor KK, atau nama, supaya bisa menjawab pertanyaan pendaftar.
38. Sebagai verifikator, saya ingin dua verifikator tidak bisa memutuskan pendaftaran yang sama dengan hasil bertentangan, supaya statusnya tidak kacau.

**Admin: program, rute, bis**

39. Sebagai admin, saya ingin membuat dan mengatur program aktif (nama, jadwal buka/tutup, tanggal keberangkatan), supaya aplikasi mengikuti jadwal resmi.
40. Sebagai admin, saya ingin pendaftaran otomatis terbuka dan tertutup sesuai jadwal, supaya tidak perlu menekan tombol pada jam tertentu.
41. Sebagai admin, saya ingin menutup pendaftaran secara manual sebelum jadwal, supaya bisa menghentikan pendaftaran kalau keadaan berubah.
42. Sebagai admin, saya ingin menambah bis dan mengatur kapasitasnya per rute, supaya kuota sesuai armada yang tersedia.
43. Sebagai admin, saya ingin ditolak dengan pesan yang menyebut selisihnya saat mengurangi bis atau kapasitas di bawah kursi yang sudah dipakai, supaya saya tidak membuat kuota minus.
44. Sebagai admin, saya ingin mengelola akun verifikator dan petugas check-in, supaya hanya orang berwenang yang bisa masuk.
45. Sebagai admin, saya ingin mengarsipkan program yang selesai menjadi hanya-baca tanpa file KK, supaya data lama bisa dirujuk tanpa menyimpan dokumen sensitif.
46. Sebagai admin, saya ingin data pribadi dihapus atau dianonimkan 90 hari setelah tanggal keberangkatan, supaya program memenuhi UU PDP.

**Admin: pemantauan**

47. Sebagai admin, saya ingin dashboard per rute berisi jumlah pendaftar, menunggu, diterima, ditolak, dan kuota tersisa, supaya saya tahu keadaan setiap rute.
48. Sebagai admin, saya ingin membuka tautan wa.me ke nomor WhatsApp pendaftar, supaya bisa menghubungi mereka tanpa menyalin nomor.
49. Sebagai admin, saya ingin melihat log aksi admin dan verifikator (siapa, kapan, apa), supaya setiap keputusan bisa dipertanggungjawabkan.
50. Sebagai admin, saya ingin melihat dan mengunduh file KK, supaya saya bisa menangani keberatan pendaftar.

**Admin: pembagian bis**

51. Sebagai admin, saya ingin tombol buat pembagian diblokir selama masih ada pendaftaran menunggu di rute itu, supaya tidak ada pendaftar yang terlewat.
52. Sebagai admin, saya ingin membuat pembagian otomatis yang mengisi bis satu per satu mulai dari keluarga terbesar, supaya kursi terpakai seefisien mungkin.
53. Sebagai admin, saya ingin satu pendaftaran tidak pernah dipecah ke dua bis, supaya keluarga tetap bersama.
54. Sebagai admin, saya ingin diberi tahu pendaftaran mana yang tidak muat di bis mana pun, supaya saya bisa memindahkan keluarga lain atau menambah bis.
55. Sebagai admin, saya ingin mengulang pembagian, supaya bisa mulai lagi setelah mengubah bis.
56. Sebagai admin, saya ingin memindahkan keluarga antar-bis secara manual dan ditolak kalau bis tujuan tidak cukup, supaya bisa menyesuaikan pembagian tanpa melebihi kapasitas.
57. Sebagai admin, saya ingin mengumumkan pembagian setelah pendaftaran ditutup, supaya nomor bis tampil di halaman status pendaftar.
58. Sebagai admin, saya ingin melihat manifest per bis (nama, usia, keterangan balita), supaya bisa memeriksa isi tiap bis.
59. Sebagai admin, saya ingin mengekspor manifest ke Excel dan PDF per rute dan per bis, supaya bisa dibagikan dan dicetak.

**Petugas check-in**

60. Sebagai petugas, saya ingin masuk dengan akun saya sendiri, supaya kehadiran yang saya tandai tercatat atas nama saya.
61. Sebagai petugas, saya ingin memilih rute dan bis lalu melihat daftar penumpangnya, supaya saya hanya mengurus bis yang saya jaga.
62. Sebagai petugas, saya ingin melihat nama, usia, dan NIK yang disamarkan sebagian, supaya bisa mencocokkan identitas tanpa melihat data lengkap.
63. Sebagai petugas, saya ingin mencari dengan nama atau kode pendaftaran, supaya cepat menemukan keluarga di antrean.
64. Sebagai petugas, saya ingin memindai QR di halaman status pendaftar, supaya tidak perlu mengetik kode.
65. Sebagai petugas, saya ingin diberi tahu kalau penumpang yang dipindai terdaftar di bis lain, supaya bisa mengarahkannya ke bis yang benar.
66. Sebagai petugas, saya ingin menandai penumpang hadir satu per satu, supaya bisa mencatat anggota keluarga yang datang terpisah.
67. Sebagai petugas, saya ingin tombol "hadir semua" per keluarga, supaya keluarga yang datang bersama cepat diproses.
68. Sebagai petugas, saya ingin menandai penumpang tidak hadir, supaya kursi kosong tercatat.
69. Sebagai petugas, saya ingin melihat ringkasan hadir, tidak hadir, dan belum per bis, supaya tahu kapan bis siap berangkat.
70. Sebagai petugas, saya ingin mencetak PDF manifest per bis sebelum hari keberangkatan, supaya ada cadangan kalau internet bermasalah.
71. Sebagai petugas, saya tidak ingin bisa melihat file KK, nomor WhatsApp, atau mengubah pembagian, supaya akses saya sebatas tugas check-in.

## Keputusan Implementasi

**Arsitektur**
- Satu aplikasi web monolit dengan tampilan dirender server dan responsif untuk ponsel. Kerangka kerja (Laravel atau Django) dipilih di tiket pertama dan dicatat sebagai ADR. Database relasional (PostgreSQL atau MySQL).
- Ikuti ketentuan Kominfo/Komdigi untuk aplikasi pemerintah kalau ada.

**Modul**
- **Program**: satu program aktif berisi nama, jadwal buka, jadwal tutup, tanggal keberangkatan, penanda tutup manual, dan status arsip. Status "pendaftaran buka" ditentukan dari jam sekarang, jadwal, dan penanda tutup manual.
- **Rute dan bis**: empat rute tetap sebagai data awal. Bis berisi rute, nomor bis, dan kapasitas. Kuota rute = jumlah kapasitas bis.
- **Kuota**: menyediakan "kursi tersisa per rute" = kuota dikurangi kursi terpakai semua pendaftaran diterima; pendaftaran menunggu tidak memesan kursi. Orang menunggu verifikasi (tanpa balita) ditampilkan terpisah. Terima ditolak kalau kursi tidak cukup (alasan standar "Kuota rute penuh" tersedia). Pengecekan dan penyimpanan dilakukan dalam satu transaksi dengan penguncian baris rute supaya pengiriman bersamaan tidak melampaui kuota. Dipakai oleh formulir, kirim ulang, penerimaan, dan pengurangan kapasitas bis.
- **Pendaftaran**: menyimpan nomor KK, nama pendaftar, nomor WhatsApp, rute, file KK, status, alasan penolakan, kode pendaftaran, dan bis (setelah pembagian). Penumpang menyimpan nama, NIK, usia hasil hitung, dan usia koreksi.
  - Transisi status: (baru) → menunggu → diterima | ditolak; ditolak → menunggu (kirim ulang, selama buka). Tidak ada pembatalan.
  - Satu nomor KK hanya boleh punya satu pendaftaran menunggu atau diterima per program. NIK tidak dicek dobel antar-pendaftaran.
  - Kode pendaftaran acak, pendek, tidak berurutan, dan tidak bisa ditebak, karena menjadi satu-satunya akses ke halaman status.
- **Usia dari NIK** (modul logika murni). Antarmuka: `(NIK, tanggal keberangkatan) → usia dalam tahun | tidak valid`.
  - NIK harus 16 digit angka. Digit 7–12 adalah DDMMYY. Kalau DD > 40, penumpang perempuan dan tanggal sebenarnya DD − 40.
  - Abad: kalau YY lebih besar dari dua digit tahun tanggal keberangkatan, tahunnya 19YY; selain itu 20YY.
  - Tanggal yang tidak ada (mis. 31 Februari) berarti tidak valid.
  - Balita = usia di bawah 2 tahun pada tanggal keberangkatan. Usia koreksi verifikator, kalau ada, menggantikan hasil hitung.
- **Pembagian bis** (modul logika murni). Antarmuka: `(daftar bis dengan kapasitas, daftar pendaftaran diterima dengan kursi terpakai dan waktu daftar) → penempatan pendaftaran ke bis + daftar yang tidak muat`.
  - Pendaftaran diurutkan dari kursi terpakai terbesar; ukuran yang sama diurutkan menurut waktu daftar supaya hasilnya deterministik.
  - Bis diisi satu per satu sampai penuh; pendaftaran yang tidak muat di bis sekarang dicoba di bis berikutnya. Satu pendaftaran tidak pernah dipecah.
  - Pendaftaran yang tidak muat di bis mana pun dikembalikan sebagai daftar terpisah untuk ditangani admin.
- **Pembagian (alur admin)**: draf pembagian per rute dibuat dari modul di atas, bisa dibuat ulang, dan diubah dengan memindahkan satu pendaftaran ke bis lain (ditolak kalau kursi tidak cukup). Mengumumkan hanya bisa setelah pendaftaran ditutup (jadwal atau manual) dan tidak ada pendaftaran menunggu di rute itu, dan sesudahnya pendaftaran program itu tidak bisa dibuka lagi. Tombol umumkan mengunci pembagian; setelah itu halaman status menampilkan nomor bis. Membuat pembagian ditolak selama ada pendaftaran menunggu di rute itu.
- **Check-in**: status kehadiran per penumpang: belum, hadir, tidak hadir. Penandaan per penumpang atau "hadir semua" per pendaftaran. Hanya bisa setelah pembagian diumumkan. Tidak ada penumpang dadakan; kursi yang tidak hadir dibiarkan kosong.
- **Ekspor**: manifest per rute dan per bis dalam Excel dan PDF.
- **Dashboard**: hitungan per rute untuk pendaftar, menunggu, diterima, ditolak, dan kuota tersisa.
- **Log audit**: setiap aksi admin dan verifikator dicatat (pengguna, waktu, aksi, objek, ringkasan perubahan). Hanya bisa dibaca admin.
- **Retensi data**: tugas terjadwal yang menghapus file KK dan menganonimkan nama, NIK, serta nomor WhatsApp 90 hari setelah tanggal keberangkatan. Program yang diarsipkan hanya-baca dan tanpa file KK.

**Akses dan keamanan**
- Tiga peran berlogin: admin, verifikator, petugas check-in. Pendaftar tidak berlogin.
- File KK disimpan terenkripsi di luar folder publik dan hanya disajikan lewat endpoint yang memeriksa sesi admin atau verifikator.
- Petugas check-in hanya melihat nama, usia, bis, dan NIK yang disamarkan sebagian (mis. 6 digit pertama dan 4 terakhir terlihat).
- Captcha Cloudflare Turnstile pada formulir pendaftaran dan kirim ulang (ADR 0004).
- Batas pengiriman pada formulir dan halaman status per alamat IP + cookie perangkat, dengan plafon per IP.
- File KK divalidasi di server (tipe dan ukuran) meskipun sudah dikompres di browser.
- Asumsi skala: ratusan sampai kurang dari seribu pendaftaran per program.

**WhatsApp**: nomor hanya disimpan sebagai kontak; admin memakai tautan wa.me. Tidak ada pesan otomatis.

## Keputusan Pengujian

- **Tes yang baik** menguji perilaku yang terlihat dari luar (respons HTTP, isi halaman, file ekspor, status yang tersimpan), bukan detail implementasi seperti nama tabel atau fungsi internal. Tes harus tetap lulus kalau internal modul dirombak tanpa mengubah perilaku.
- **Seam utama: antarmuka HTTP aplikasi.** Tes mengirim request seperti browser, dengan database uji, penyimpanan file palsu, dan jam palsu (untuk jadwal buka/tutup, tanggal keberangkatan, dan retensi 90 hari). Skenario dari ujung ke ujung yang harus lulus:
  daftar → verifikator menerima → admin menutup pendaftaran → buat pembagian → umumkan → petugas check-in.
  Juga dicakup: rute penuh dan terbuka lagi, KK dobel, tolak lalu kirim ulang, pengumuman sebelum pendaftaran ditutup, pendaftaran di luar jadwal, tutup manual, pengurangan kapasitas yang diblokir, pembagian yang diblokir saat masih ada yang menunggu, pemindahan manual yang melebihi kapasitas, hak akses per peran (mis. petugas tidak bisa mengunduh KK, pendaftar tidak bisa membuka halaman admin), isi log audit, dan anonimisasi setelah 90 hari.
- **Seam kedua: dua modul logika murni**, diuji langsung karena banyak kasus tepi:
  - Usia dari NIK: laki-laki dan perempuan, batas abad, ulang tahun tepat pada tanggal keberangkatan, balita tepat 2 tahun, 29 Februari, tanggal tidak valid, NIK bukan 16 digit atau berisi huruf.
  - Pembagian bis: semua muat pas, keluarga terbesar lebih dulu, keluarga tidak dipecah, sisa kursi terpecah sehingga ada yang tidak muat, balita tidak memakai kursi, hasil deterministik untuk masukan yang sama.
- **Prior art**: belum ada, karena proyek ini dimulai dari nol. Tiket pertama menyiapkan kerangka tes HTTP dan tes modul murni; tiket berikutnya mengikuti pola itu.

## Di Luar Cakupan

- Pesan WhatsApp otomatis (hanya tautan wa.me).
- Daftar tunggu.
- OCR file KK dan pengecekan domisili otomatis.
- Pengecekan NIK dobel antar-pendaftaran.
- Mode offline untuk check-in.
- Penumpang dadakan pada hari keberangkatan.
- Jam dan titik kumpul per rute (tahap lanjutan).
- Lebih dari satu program aktif bersamaan.
- Akun dan login untuk pendaftar.
- Aplikasi mobile native.

## Catatan Lain

- Tiga aturan berikut diambil sebagai asumsi saat menulis spec, belum dikonfirmasi lewat grilling: aturan penebakan abad di NIK, penanganan pendaftaran yang tidak muat di bis mana pun, dan kirim ulang setelah ditolak yang dicek lagi ke kuota (ditolak kalau rute penuh).
- Karena semua rute berangkat serentak, tanggal keberangkatan disimpan di tingkat program, bukan rute.
- Pembagian dan check-in diberlakukan per rute, sehingga satu rute bisa diumumkan lebih dulu dari rute lain.
