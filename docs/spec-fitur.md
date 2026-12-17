# Spesifikasi Fitur: Aplikasi Mudik Gratis

Dokumen ini menggambarkan **apa yang dilakukan aplikasi saat ini** (per 2026-12-15), ditulis supaya bisa dipakai untuk membangun ulang aplikasi di project baru. Isinya perilaku, aturan, dan data, bukan kode.

- Istilah domain mengikuti `CONTEXT.md` (salin berkas itu apa adanya ke project baru). Dokumen ini tidak mengulang definisinya; kalau ada istilah tebal seperti **Kuota** atau **Antrean**, artinya ada di sana.
- `docs/spec-mudik-gratis.md` adalah spec awal dan sudah usang (rute tetap empat, satu program saja, tanpa tutup rute, cabut penerimaan, dan seterusnya). Dokumen ini yang berlaku.
- Tanda **[Penting]** menandai aturan yang gampang terlewat saat membangun ulang dan harus dites.

## 1. Gambaran

Aplikasi web pendaftaran mudik gratis Dinas Perhubungan untuk keberangkatan dari Palangkaraya. Satu aplikasi menangani seluruh siklus satu **program**: pendaftaran oleh masyarakat tanpa akun, verifikasi KK, pembagian bis, pengumuman, check-in hari keberangkatan, sampai arsip dan penghapusan data pribadi.

Skala: ratusan sampai kurang dari seribu pendaftaran per program. Bahasa antarmuka: Indonesia. Zona waktu: `Asia/Jakarta` (WIB), semua jadwal disimpan dan ditampilkan dalam WIB. Hanya mode terang.

### Tech stack target

| Lapisan | Pilihan |
| --- | --- |
| Framework | Laravel 13 (PHP 8.3+) |
| Database | MySQL 8 (InnoDB). Tes boleh memakai SQLite. |
| Tampilan | Inertia + React + TypeScript + Tailwind + shadcn/ui, tanpa SSR |
| Autentikasi akun berlogin | Laravel Fortify |
| Penyimpanan file KK | Disk privat; produksi S3 (bucket privat, tanpa versioning) |
| Lain-lain | Cloudflare Turnstile (captcha), library QR, PDF (dompdf), Excel (openspout) |

Catatan untuk peralihan ke Fortify: aplikasi sekarang memakai login buatan sendiri dengan **username** (bukan email) dan tanpa fitur lupa kata sandi atau registrasi mandiri. Di project baru, matikan fitur Fortify yang tidak dipakai (registrasi, reset kata sandi lewat email, verifikasi email, 2FA kecuali memang diinginkan) dan atur `username` sebagai kolom login. Lihat bagian 9.

## 2. Peran dan hak akses

| Peran | Login | Halaman | Boleh |
| --- | --- | --- | --- |
| Pendaftar | Tidak | `/`, `/panduan`, `/daftar`, `/status/{kode}` | Mendaftar, melihat status, kirim ulang kalau ditolak |
| Admin | Ya | `/admin/*` | Semua pengelolaan, plus bertindak sebagai cadangan verifikator |
| Verifikator | Ya | `/verifikator/*` | Menerima/menolak pendaftaran, koreksi usia, membuka file KK |
| Petugas check-in | Ya | `/checkin/*` | Menandai kehadiran, memindai QR, mengunduh PDF manifest per bis |

- Setiap peran hanya membuka halamannya sendiri; peran lain mendapat 403. Pengguna yang belum login dialihkan ke `/login`.
- Petugas check-in **tidak** boleh melihat file KK, nomor WhatsApp, atau mengubah pembagian.
- File KK (`/kk/{pendaftaran}`) hanya untuk admin dan verifikator.
- Akun yang dinonaktifkan saat masih login langsung dikeluarkan di permintaan berikutnya.
- Satu akun = satu orang = satu peran. Akun tidak pernah dihapus, hanya dinonaktifkan (supaya log audit tetap bisa ditelusuri).

## 3. Siklus program

Status program: `disiapkan` → `aktif` → `diarsipkan`. Tidak ada jalan mundur.

### 3.1 Program disiapkan
- Boleh lebih dari satu, jadwal boleh tumpang tindih, hanya terlihat admin.
- Admin membuat, mengubah, dan menghapus program disiapkan.
- Isian: nama (maks 150), jadwal buka, jadwal tutup (harus setelah jadwal buka), tanggal keberangkatan (tidak boleh sebelum **hari** jadwal tutup; di hari yang sama boleh).
- Admin memilih rute yang dilayani dari daftar induk rute, dan menambah bis per rute.

### 3.2 Mengaktifkan
Admin mengaktifkan manual. Ditolak kalau:
1. sudah ada program aktif lain,
2. jadwal belum lengkap,
3. jadwal tutup sudah lewat,
4. belum ada rute dipilih,
5. ada rute terpilih yang belum punya bis.

### 3.3 Program aktif
Hanya satu program aktif. Semua halaman publik dan pekerjaan operasional mengacu ke program ini.

**Jadwal pendaftaran** (turunan dari jam sekarang, bukan data tersimpan):
- `belum dibuka`: sebelum jadwal buka.
- `buka`: dari jadwal buka (termasuk) sampai jadwal tutup (tidak termasuk), dan tidak ditutup manual.
- `ditutup`: setelah jadwal tutup, atau ditutup manual.

**Tutup manual**: admin menutup pendaftaran sebelum jadwal tutup dan bisa membatalkannya (status kembali mengikuti jadwal). **[Penting]** Setelah ada satu rute yang **diumumkan**, pendaftaran program tidak bisa dibuka lagi: membatalkan tutup manual dan perubahan jadwal yang membuat status bukan `ditutup` ditolak.

**Mengubah tanggal keberangkatan** menghitung ulang usia semua penumpang (kecuali yang punya usia koreksi). Ditolak kalau balita yang jadi memakai kursi membuat kursi pendaftaran diterima melampaui kuota rute, atau (sesudah diumumkan) membuat bis kelebihan muatan.

### 3.4 Arsip
- Admin mengarsipkan program aktif hanya kalau pendaftarannya tidak buka. Tidak bisa dibatalkan.
- Efek: semua file KK program itu dihapus; kuota per rute dan nomor bis yang sudah diumumkan **disalin** ke arsip (karena bis bisa diubah sesudahnya); verifikasi dan check-in berhenti; link grup WhatsApp disembunyikan dan dikunci. Halaman status tetap bisa dibuka, tanpa QR dan grup WhatsApp.
- Setelah itu admin bisa mengaktifkan program berikutnya.
- Halaman arsip admin menampilkan pendaftaran program lama (50 per halaman) dengan ringkasan per rute.

### 3.5 Anonimisasi (retensi data)
Tugas terjadwal harian (00:30), menyasar program yang sudah diaktifkan dan belum dianonimkan, dengan tanggal keberangkatan 90 hari atau lebih di belakang.
- Dihapus: nama, NIK, nomor KK, nomor WhatsApp, **seluruh** alasan penolakan, file KK.
- Tetap: usia, status, rute, kode pendaftaran (supaya ringkasan per rute tetap ada).
- Program aktif yang belum diarsipkan ikut diarsipkan dulu. Program disiapkan dilewati.
- Gagal di satu program tidak menahan yang lain; dicoba lagi besok. Dicatat di log audit tanpa pengguna.

## 4. Fitur pendaftar (publik, tanpa akun)

### 4.1 Beranda `/`
- Kalau ada program aktif: nama program, jadwal buka, jadwal tutup, tanggal keberangkatan (format "Senin, 3 Januari 2027"), status jadwal pendaftaran.
- Per rute: kuota, sisa kuota ("N kursi kosong"), jumlah orang menunggu verifikasi (disebut hanya kalau > 0), dan keterangan "Ditutup" atau "Penuh" (tutup menang atas penuh).
- Kalau tidak ada program aktif: pesan bahwa belum ada program.
- Tautan ke panduan dan formulir. Gambar pratinjau tautan (Open Graph) di `/og.jpg`.

### 4.2 Panduan `/panduan`
Halaman statis yang menjelaskan seluruh perjalanan pendaftar: persiapan, mengisi formulir, menyimpan kode pendaftaran, verifikasi, kirim ulang, gabung grup WhatsApp, pengumuman bis, check-in. Selalu bisa dibuka, juga saat tidak ada program aktif. Tidak memuat jadwal, rute, atau kuota. Memuat **Kontak bantuan** (nomor WhatsApp Dinas, dari konfigurasi `KONTAK_BANTUAN`) dan menjelaskan bahwa pendaftaran tidak bisa dibatalkan sendiri.

### 4.3 Formulir pendaftaran `/daftar`
Hanya bisa dikirim saat jadwal pendaftaran `buka`. Di luar itu tampil pesan belum dibuka atau sudah ditutup.

| Isian | Aturan |
| --- | --- |
| Nomor KK | wajib, tepat 16 digit |
| Nama pendaftar | wajib, maks 100 |
| Nomor WhatsApp | wajib; diketik sebagai 08..., disimpan sebagai `628` + 7 sampai 12 digit |
| Rute | wajib, harus rute yang dilayani program, tidak ditutup, tidak penuh |
| Penumpang | 1 sampai 5 baris, tiap baris nama (wajib, maks 100) dan NIK |
| NIK | wajib, 16 digit, tanggal lahir di dalamnya harus valid (lihat 4.5) |
| File KK | wajib; JPG, PNG, atau PDF; maks 5 MB (validasi di server) |
| Persetujuan PDP | wajib dicentang (UU 27/2022; menyebut Cloudflare) |
| Captcha | Cloudflare Turnstile wajib lolos; satu token sekali pakai |

Perilaku:
- Foto JPG/PNG besar diperkecil menjadi JPEG di browser sebelum diunggah. PDF tidak diubah.
- Halaman menampilkan peringatan bahwa pendaftaran yang sudah dikirim tidak bisa dibatalkan.
- Balita (usia di bawah 2 tahun pada tanggal keberangkatan) tidak memakai kursi tetapi tetap dihitung dalam batas 5 penumpang. Antarmuka menjelaskan ini.
- Rute penuh atau ditutup tampil tetapi tidak bisa dipilih.
- Responsif untuk ponsel.

Saat dikirim (satu transaksi, dengan kunci baris rute):
1. Cek jadwal `buka`, rute dilayani dan tidak ditutup.
2. **[Penting]** Cek **satu KK satu pendaftaran aktif**: ditolak kalau nomor KK sudah punya pendaftaran `menunggu` atau `diterima` di program ini, di rute mana pun. NIK tidak dicek dobel.
3. **[Penting]** Cek kuota: kebutuhan kursi (penumpang non-balita) harus muat di sisa kuota. Pendaftaran yang hanya berisi balita tetap ditolak kalau rute penuh. Kalau kuota habis tepat saat kirim, tampil pesan jelas dan **tidak ada yang tersimpan**.
4. Simpan pendaftaran berstatus `menunggu`, hitung usia tiap penumpang, simpan file KK terenkripsi, buat kode pendaftaran.
5. Arahkan ke halaman status dengan kode yang jelas ditampilkan; pendaftar disuruh menyimpannya.

### 4.4 Kode pendaftaran
8 karakter acak tanpa `0`, `O`, `1`, `I`, `L`. Tidak berurutan, tidak bisa ditebak, unik. Ini satu-satunya akses ke halaman status. Input di URL atau kolom pencarian dirapikan (huruf besar, spasi dibuang).

### 4.5 Usia dari NIK (logika murni)
Antarmuka: `(NIK, tanggal keberangkatan) → usia tahun | tidak valid`.
- NIK harus 16 digit angka.
- Digit ke-7 sampai 12 adalah `DDMMYY`. Kalau `DD` > 40, penumpang perempuan dan tanggal sebenarnya `DD − 40`.
- Abad: kalau `YY` lebih besar dari dua digit terakhir tahun keberangkatan, tahunnya `19YY`; selain itu `20YY`.
- Tanggal yang tidak ada (mis. 31 Februari) berarti tidak valid. 29 Februari ditangani benar.
- Usia = selisih tahun pada tanggal keberangkatan (ulang tahun tepat di hari itu sudah dihitung).
- **Usia berlaku** = usia koreksi kalau ada, selain itu usia hitung. Balita = usia berlaku < 2.

### 4.6 Halaman status `/status/{kode}`
Pencarian lewat `/status?kode=` lalu dialihkan ke `/status/{kode}`. Kode tidak ditemukan: halaman "tidak ditemukan" yang tidak membocorkan apa pun.

Menampilkan: status ("Menunggu verifikasi", "Diterima", "Ditolak"), rute, daftar penumpang beserta usia. **Tidak** menampilkan nomor KK, NIK, atau nomor WhatsApp.
- Ditolak: alasan penolakan apa adanya (label standar + keterangan), dan tombol kirim ulang kalau memenuhi syarat (4.7).
- Diterima:
  - Belum diumumkan: keterangan bahwa nomor bis akan diumumkan.
  - Sudah diumumkan: nomor bis dan **QR** berisi kode pendaftaran.
  - **Grup WhatsApp** rute (link terbaru), atau keterangan bahwa link akan dibagikan. Disembunyikan setelah arsip.
- Program sudah diarsipkan: tanpa QR dan grup WhatsApp.

### 4.7 Kirim ulang `/status/{kode}/kirim-ulang`
- Hanya pendaftaran `ditolak`, hanya selama pendaftaran program `buka`, dan hanya kalau masih ada rute yang tidak ditutup.
- Memperbaiki data, penumpang, rute, dan file KK. Nomor KK, NIK, dan WhatsApp harus **diketik ulang**; nilai lama hanya tampil tersamar.
- Captcha dan persetujuan PDP wajib lagi. File KK baru wajib kalau yang lama sudah tidak ada.
- Aturan sama dengan kirim baru: satu KK satu pendaftaran aktif, kuota, rute tidak ditutup dan tidak penuh (rute yang ditutup tidak bisa dipilih; pendaftar hanya bisa pindah rute lain).
- Efek: status kembali `menunggu`, waktu **diajukan** diperbarui (masuk ke belakang antrean), penumpang lama diganti sehingga usia koreksi hilang, penanda cabut penerimaan dihapus.
- **Tanpa pembatalan**: pendaftar tidak punya tombol batal. Salah isi hanya diperbaiki lewat kirim ulang setelah ditolak atau dicabut.

### 4.8 Pembatasan laju
- Kirim dan kirim ulang: 10 per menit per (IP + cookie perangkat).
- Halaman status dan form kirim ulang: 30 per menit per (IP + cookie perangkat).
- **Plafon per IP** (semua perangkat digabung): bawaan 100 pengiriman dan 300 halaman status per menit, bisa diatur lewat konfigurasi.
- **Cookie perangkat**: nilai acak 40 karakter, HttpOnly, terenkripsi, umur 1 tahun, tanpa data pribadi. Permintaan tanpa cookie berbagi satu jatah per IP.
- Lewat batas: halaman "terlalu banyak permintaan" yang ramah.
- Pencarian `/status?kode=` yang hanya mengalihkan tidak dihitung.

## 5. Fitur verifikator

### 5.1 Antrean
- Beranda verifikator menampilkan jumlah menunggu per rute beserta sisa kuota. Per rute: daftar pendaftaran `menunggu` di program aktif, 50 per halaman, urut paling lama **diajukan** dulu (kirim ulang masuk ke belakang).
- **[Penting]** Urutan tidak dipaksakan: verifikator boleh memutuskan yang mana saja.
- Pencarian: kode, nomor KK, nama pendaftar, nama penumpang (pencocokan sebagian, tanpa membedakan huruf besar-kecil; `%` dan `_` dibuang dari masukan).

### 5.2 Detail pendaftaran
Menampilkan data pendaftar, penumpang (nama, NIK, usia, penanda balita, usia koreksi), rute dan sisa kuotanya, file KK (gambar atau PDF, tombol putar untuk pratinjau gambar), dan tautan WhatsApp ke pendaftar (pesan kosong selama masih menunggu). Setiap pembukaan file KK dicatat di log audit.

### 5.3 Menerima
Hanya pendaftaran `menunggu`. Ditolak kalau:
- rute belum punya bis, atau
- sisa kuota tidak cukup untuk kursi pendaftaran itu.

Dicek dalam transaksi dengan kunci baris rute. **[Penting]** Penanda versi (`diajukan_pada`) dikirim bersama formulir keputusan; kalau pendaftaran sudah berubah (kirim ulang) atau sudah diputuskan verifikator lain, keputusan ditolak dengan pesan. Dua verifikator tidak bisa memutuskan hal yang sama secara bertentangan.

### 5.4 Menolak
Alasan standar wajib, ditambah keterangan bebas (maks 500 karakter); keterangan **wajib** kalau memilih "Lainnya".

Alasan untuk menolak: KK tidak terbaca; nama atau NIK penumpang tidak sesuai KK; nomor KK tidak sesuai; domisili tidak sesuai; **Kuota rute penuh**; Lainnya. (Nilai internal ada di enum `AlasanPenolakan`.)

Keputusan tidak bisa diubah, kecuali lewat **Cabut penerimaan** (admin).

### 5.5 Koreksi usia
Verifikator mengisi usia 0 sampai 120 untuk satu penumpang kalau hitung NIK salah. Menggantikan usia hitung untuk balita, kursi terpakai, dan tampilan; tidak ikut dihitung ulang saat tanggal keberangkatan berubah.
- Hanya untuk pendaftaran `menunggu` atau `diterima` (ikuti kode untuk batas tepatnya).
- Pendaftaran diterima: koreksi yang membuat balita memakai kursi ditolak kalau rute penuh; sesudah diumumkan ditolak kalau bisnya jadi kelebihan muatan.

### 5.6 Menghubungi pendaftar
Tombol "Hubungi lewat WhatsApp" (`https://wa.me/62...`) di detail dan di pesan hasil keputusan. Hanya membuka percakapan; pesan bisa terisi dari **template** tetapi petugas yang mengirim. Aplikasi tidak mencatat sudah dihubungi atau belum.

**Template pesan** (teks tetap, tidak bisa diubah dari aplikasi): diterima, ditolak, ditolak karena kuota penuh, penerimaan dicabut (untuk "Tidak jadi berangkat": konfirmasi permintaan keluarga, tanpa permintaan maaf). Menyesuaikan keadaan saat dibuka:
- tanpa link grup WhatsApp kalau belum diisi,
- tanpa ajakan kirim ulang kalau pendaftaran ditutup atau semua rute ditutup,
- mengajak pindah rute kalau hanya rute pendaftaran itu yang ditutup.

Memuat kode pendaftaran dan link halaman status. Tidak memuat NIK atau nomor KK.

## 6. Fitur admin

### 6.1 Dashboard `/admin`
Ringkasan per rute di program aktif: pendaftar (jumlah pendaftaran, satu per KK), menunggu, diterima, ditolak, kursi terpakai, kuota, kuota tersisa.

### 6.2 Program (`/admin/program`)
Daftar semua program (disiapkan, aktif, diarsipkan), buat, ubah, hapus (hanya disiapkan), aktifkan, tutup manual, buka kembali, arsipkan. Aturan di bagian 3.

### 6.3 Rute
- **Daftar induk rute** (`/admin/rute`): tambah, ganti nama (maks 50, unik; berlaku juga di arsip), hapus (hanya yang belum pernah dipakai). Urutan tampil mengikuti kolom `urutan`.
- **Rute per program**: admin memilih rute yang dilayani. Rute tidak bisa dikeluarkan dari program aktif kalau sudah ada pendaftaran di situ, apa pun statusnya.
- **Tutup rute / buka kembali**: per rute per program; boleh selama program disiapkan atau aktif, apa pun jadwal pendaftarannya.
  - Rute ditutup tampil "Ditutup" (juga kalau penuh) dan tidak bisa dipilih di formulir, termasuk kirim ulang.
  - Pendaftaran menunggu di rute itu tetap diverifikasi. **Umumkan** tetap menunggu jadwal `ditutup`.
  - Membuka rute tidak membuka pendaftaran yang sudah ditutup. Membatalkan tutup manual tidak membuka rute yang ditutup. Semua rute boleh ditutup tanpa mengubah status jadwal.
- **Grup WhatsApp rute**: satu link (`https://chat.whatsapp.com/...`) per rute per program; boleh diatur selama program disiapkan atau aktif, juga sesudah diumumkan; tidak wajib untuk mengaktifkan program; halaman status selalu memakai link terbaru; dikunci setelah arsip.

### 6.4 Bis
- Milik satu program dan satu rute. Isian: nomor (maks 20, unik per program+rute), kapasitas (1 sampai 100).
- **Kuota rute** = total kapasitas bis rute itu di program itu. Program baru mulai tanpa bis.
- **[Penting]** Ditolak dengan pesan yang menyebut selisihnya kalau menghapus bis atau mengurangi kapasitas sehingga kuota di bawah kursi terpakai (kuota minus).
- Sesudah rute diumumkan: ditolak menghapus bis di rute itu, mengganti nomor bis yang sudah ada pendaftarnya, dan mengurangi kapasitas di bawah kursi terisi.

### 6.5 Akun (`/admin/akun`)
- Buat akun verifikator atau petugas check-in: nama (maks 100), username (maks 50, huruf/angka/`-`/`_`, unik), kata sandi (min 8).
- Nonaktifkan dan aktifkan kembali; ganti kata sandi; ubah peran (hanya antara verifikator dan petugas check-in, berlaku di tindakan berikutnya).
- Akun admin pertama dibuat lewat perintah konsol `admin:buat` (tanya nama, username, kata sandi).

### 6.6 Cari dan lihat pendaftaran (`/admin/pendaftaran`)
Daftar pendaftaran program aktif (50 per halaman), dicari lewat kode, nomor KK, nama pendaftar, atau nama penumpang. Detail memuat semua data verifikator plus bis, tautan WhatsApp, file KK, dan tombol keputusan. Admin tidak punya **antrean**.

### 6.7 Admin sebagai cadangan verifikator
Admin bisa menerima, menolak, dan mengoreksi usia dari detail pendaftaran dengan aturan identik dengan verifikator (hanya `menunggu` yang bisa diputuskan).

### 6.8 Cabut penerimaan
Admin (bukan verifikator) mengubah `diterima` menjadi `ditolak`, dengan penanda `penerimaan_dicabut`.
- Alasan: daftar yang sama dengan menolak **tanpa** "Kuota rute penuh", **ditambah** "Tidak jadi berangkat (atas permintaan keluarga)" dan "Pendaftaran ganda". Keterangan wajib kalau "Lainnya".
- Kursi kembali ke kuota. Setelah diumumkan: pendaftaran keluar dari bis dan manifest; penempatan pendaftaran lain tidak berubah.
- Ditolak kalau ada penumpangnya yang sudah `hadir`, atau program sudah diarsipkan.
- Tidak bisa dipulihkan; jalan kembali hanya kirim ulang.

### 6.9 Log audit (`/admin/log`)
Hanya admin, hanya baca, 50 per halaman, terbaru dulu. Saringan: pengguna, aksi, dari tanggal, sampai tanggal (saringan salah diabaikan dan pesannya tampil di halaman yang sama).
Aksi yang dicatat: login (semua peran), buat/ubah/hapus program, aktifkan, tutup manual, batalkan tutup manual, tambah/ubah/hapus rute, tambah/keluarkan rute program, tutup/buka rute, ubah grup WhatsApp, tambah/ubah/hapus bis, buat akun, nonaktifkan/aktifkan akun, ganti kata sandi, ubah peran, terima, tolak, cabut penerimaan, koreksi usia, buka file KK, buat pembagian, pindah bis, umumkan pembagian, check-in, unduh manifest, arsip program, anonimkan data.

Aturan log (ADR 0003):
- Hanya ditambah; tidak bisa diubah atau dihapus dari aplikasi.
- Ditulis lewat satu pintu, dalam transaksi yang sama dengan aksinya; hanya dicatat kalau aksi berhasil dan benar-benar mengubah sesuatu.
- Objek berupa teks yang tetap terbaca walau data berubah (mis. `Pendaftaran K7M2QX9P`, `Bis S-01 (Sampit, Mudik Gratis Lebaran 2027)`).
- **[Penting]** Tidak memuat nama, NIK, nomor KK, nomor WhatsApp, atau kata sandi, karena log tidak ikut dianonimkan. Penumpang disebut menurut urutan. Untuk penolakan hanya label alasan standar, tanpa keterangan bebas.
- Arsip dan anonimisasi oleh tugas terjadwal dicatat tanpa pengguna.

### 6.10 Pemantauan teknis
Laravel Pulse di `/pulse`, hanya untuk admin aktif. Opsional di project baru.

## 7. Pembagian bis, pengumuman, dan manifest

### 7.1 Pembagian (admin, per rute per program)
- Satu pembagian per rute per program. Berstatus draf sampai **diumumkan**.
- **[Penting]** Tidak bisa dibuat selama masih ada pendaftaran `menunggu` di rute itu.
- Bisa **dibuat ulang** (menggantikan penempatan sebelumnya) selama belum diumumkan.

**Algoritma (logika murni, deterministik):** masukan = bis (nomor, kapasitas) dan pendaftaran diterima (kursi terpakai, waktu daftar). Keluaran = penempatan + daftar tidak muat.
1. Urutkan pendaftaran dari kursi terpakai terbesar; ukuran sama menurut **waktu daftar** (waktu pertama mendaftar, tidak bergeser karena kirim ulang).
2. Urutkan bis menurut **nomor alami** (S-2 sebelum S-10).
3. Tiap pendaftaran masuk ke bis pertama yang sisa kursinya cukup. Satu pendaftaran tidak pernah dipecah.
4. Yang tidak muat di bis mana pun menjadi daftar **tidak muat** untuk ditangani admin.
5. Balita tidak memakai kursi.

Catatan:
- Pendaftaran yang diterima sesudah draf dibuat belum punya bis sampai draf dibuat ulang.
- Draf bisa basi kalau bis atau kursi terpakai berubah; bis kelebihan muatan diberi peringatan.

### 7.2 Pindah bis
Admin memindahkan satu pendaftaran diterima ke bis lain di rute yang sama, atau menempatkan yang belum punya bis. Ditolak kalau sisa kursi bis tujuan tidak cukup. Setelah diumumkan tidak bisa dipindah.

### 7.3 Umumkan (per rute)
Menampilkan nomor bis dan QR di halaman status, dan mengunci pembagian. Ditolak kalau:
- jadwal pendaftaran belum `ditutup`,
- masih ada pendaftaran `menunggu` di rute itu,
- ada pendaftaran diterima tanpa bis,
- ada bis kelebihan muatan.

Setelah diumumkan juga ditolak: membuat ulang pembagian, memindah penempatan, menghapus bis, mengganti nomor bis yang ada pendaftarnya, mengurangi kapasitas di bawah kursi terisi, koreksi usia yang membuat bis kelebihan muatan, dan mengubah tanggal keberangkatan yang membuat bis kelebihan muatan. Satu rute bisa diumumkan lebih dulu dari rute lain.

### 7.4 Manifest
Daftar penumpang per bis: kode pendaftaran, nama, usia, keterangan balita, **NIK disamarkan sebagian** (6 digit pertama dan 4 terakhir terlihat). Hanya untuk rute yang sudah diumumkan; pendaftaran tanpa bis tidak tercantum.
- Admin: lihat di layar, unduh per rute atau per bis dalam **Excel dan PDF**.
- Petugas check-in: hanya PDF per bis.
- PDF punya kolom hadir dan tanda tangan sebagai cadangan check-in kertas.
- Setiap unduhan tercatat di log audit.
- **Manifest sementara** (sebelum diumumkan): admin saja, unduh per rute atau per bis dalam Excel dan PDF dari draf pembagian. Bertanda "SEMENTARA" beserta waktu unduh, tanpa kolom hadir dan tanda tangan. Unduhan per rute juga memuat pendaftaran diterima yang belum punya bis. Tanpa draf tidak ada unduhan.

## 8. Fitur petugas check-in

- **Beranda `/checkin`**: daftar rute yang sudah diumumkan beserta bis-bisnya.
- **Halaman bis**: daftar pendaftaran dan penumpang bis itu (nama, usia, NIK tersamar, keterangan balita), dengan ringkasan hadir / tidak hadir / belum (orang, balita ikut dihitung) dan pencarian nama atau kode.
- **Menandai**: per penumpang `hadir` atau `tidak hadir`; tanda bisa diubah; yang belum ditandai berstatus `belum`. **Hadir semua** menandai semua penumpang satu pendaftaran.
- **Pindai QR** (`/checkin/bis/{bis}/pindai`): memindai QR dari halaman status atau mengetik kode. Keluarga di bis itu langsung dibuka; kalau terdaftar di bis lain, tampil peringatan dengan nomor bis yang benar. Kamera butuh HTTPS atau localhost.
- Check-in dibuka sejak pembagian rute diumumkan (tidak dibatasi tanggal keberangkatan) dan berhenti setelah arsip.
- Tidak ada penumpang dadakan; kursi tidak hadir dibiarkan kosong. Pendaftar yang tidak berangkat tanpa kabar ditandai `tidak hadir`.
- Halaman petugas berisi data pribadi: riwayat browser dienkripsi (butuh HTTPS atau localhost) dan dibersihkan saat keluar.

## 9. Autentikasi dan sesi

- Login di `/login` dengan **username** dan kata sandi. Hanya akun `aktif` yang bisa masuk. Pesan salah generik ("Username atau kata sandi salah.").
- Sesi diregenerasi saat login. Sesudah login, pengguna diarahkan ke beranda perannya (`/admin`, `/verifikator`, `/checkin`); tujuan semula dipakai hanya kalau masih di dalam area perannya.
- Logout: sesi dibatalkan, token CSRF dibuat ulang.
- Sesi disimpan di database, umur 120 menit.
- Login semua peran dicatat di log audit.
- Tidak ada registrasi mandiri, tidak ada reset kata sandi lewat email; admin mengganti kata sandi akun lain.

Pemetaan ke Fortify: pakai `Fortify::authenticateUsing` atau `username` sebagai `Features::username`, nonaktifkan `registration`, `resetPasswords`, `emailVerification`; sisipkan pemeriksaan `aktif = true`, pencatatan audit login, dan pengalihan per peran lewat `LoginResponse` kustom. Tambahkan pembatasan laju login (aplikasi sekarang belum membatasi, jadi ini perbaikan, bukan paritas).

## 10. Keamanan dan privasi

- **File KK**: dienkripsi dengan kunci aplikasi (AES-256 + MAC) sebelum disimpan, nama file UUID tanpa ekstensi, disimpan di disk privat di luar folder publik, disajikan hanya lewat endpoint yang memeriksa sesi admin atau verifikator; tipe dikenali dari isi setelah didekripsi. Kehilangan kunci aplikasi berarti file tidak terbuka; mengganti kunci wajib menyimpan kunci lama (ADR 0002). Bucket produksi privat dan tanpa versioning.
- **Data di browser**: halaman Inertia mengirim data ke browser, jadi server hanya mengirim kolom yang perlu dan menyamarkan NIK, nomor KK, serta nomor WhatsApp seperti yang ditampilkan. Dijaga dengan tes.
- **Captcha**: Cloudflare Turnstile, diperiksa lewat `siteverify` dengan batas waktu 5 detik. Gagal tertutup: kalau Cloudflare tidak bisa dihubungi atau menolak, pengiriman ditolak. Server hanya mengirim secret dan token (bukan isian formulir atau IP). Saklar darurat `CAPTCHA_AKTIF=false` (batas laju tetap berlaku).
- **Konkurensi**: pengecekan kuota dan aturan satu KK dilakukan dalam transaksi dengan penguncian baris rute (`SELECT ... FOR UPDATE`).
- **Halaman pemeliharaan**: saat aplikasi dimatikan, tampil halaman 503 mandiri (tanpa aset build), berisi identitas Dinas dan pesan sedang pemeliharaan.
- **Persetujuan PDP**: wajib dicentang sebelum kirim.

## 11. Model data (istilah domain)

| Entitas | Atribut utama |
| --- | --- |
| Pengguna | nama, username (unik), peran, aktif, kata sandi |
| Rute | nama (unik), urutan |
| Program | nama, buka_pada, tutup_pada, tanggal_berangkat, ditutup_manual, diaktifkan_pada, diarsipkan_pada, dianonimkan_pada, kuota_arsip (JSON rute → kursi) |
| Rute-program | program, rute, ditutup, grup_whatsapp |
| Bis | program, rute, nomor, kapasitas; unik (program, rute, nomor) |
| Pendaftaran | program, rute, kode (8, unik), status, nomor_kk, nama_pendaftar, nomor_whatsapp, lokasi_file_kk (kosong setelah dihapus), alasan_penolakan, diajukan_pada, penerimaan_dicabut, bis, nomor_bis_arsip, waktu dibuat |
| Penumpang | pendaftaran, nama, nik, usia (hitung), usia_koreksi, kehadiran (kosong/hadir/tidak_hadir) |
| Pembagian | program, rute, dibuat_pada, diumumkan_pada; unik (program, rute) |
| Log audit | pengguna (boleh kosong), aksi, objek, ringkasan, dicatat_pada |

**Status pendaftaran**: (baru) → `menunggu` → `diterima` | `ditolak`; `ditolak` → `menunggu` (kirim ulang, selama pendaftaran buka); `diterima` → `ditolak` (cabut penerimaan, admin). Hanya `diterima` mengurangi kuota.

**Turunan penting** (jangan disimpan, hitung dari data):
- kursi terpakai pendaftaran = penumpang − balita
- kuota rute = Σ kapasitas bis
- sisa kuota = kuota − Σ kursi terpakai pendaftaran diterima (tidak pernah tampil di bawah nol)
- orang menunggu verifikasi = Σ penumpang non-balita di pendaftaran menunggu
- rute penuh = sisa kuota nol (termasuk rute tanpa bis)
- status jadwal = f(jam sekarang, buka, tutup, tutup manual)

## 12. Tugas terjadwal dan konfigurasi

- Scheduler: `program:anonimkan` harian pukul 00:30, tanpa tumpang tindih. Butuh cron `schedule:run` tiap menit.
- Perintah konsol: `admin:buat`.
- Konfigurasi lingkungan yang dipakai: kunci Turnstile (site + secret) dan `CAPTCHA_AKTIF`; plafon IP (`PLAFON_IP_PENGIRIMAN`, `PLAFON_IP_STATUS`); `KONTAK_BANTUAN` (nomor WhatsApp Dinas); driver disk KK (`KK_DRIVER`, lokal atau S3) dan kredensial S3; trusted proxies; locale `id`, zona `Asia/Jakarta`.

## 13. Di luar cakupan

Pesan WhatsApp otomatis (hanya tautan `wa.me`), daftar tunggu, OCR KK dan pengecekan domisili otomatis, pengecekan NIK dobel, mode offline check-in, penumpang dadakan, jam dan titik kumpul per rute, lebih dari satu program aktif, akun untuk pendaftar, pembatalan oleh pendaftar, aplikasi mobile native.

## 14. Panduan membangun ulang

Urutan tiket yang disarankan (tracer bullet, tiap tiket bisa didemokan):
1. Kerangka + login Fortify (username, peran, `aktif`) + log audit satu pintu.
2. Rute induk, program (disiapkan → aktif), bis, kuota. Beranda publik.
3. Formulir pendaftaran: usia dari NIK, upload KK terenkripsi, Turnstile, satu KK satu pendaftaran, kuota dengan kunci baris, kode pendaftaran, halaman status, pembatasan laju.
4. Verifikasi: antrean, terima/tolak, alasan, koreksi usia, kirim ulang, pencarian.
5. Admin: dashboard, tutup manual, tutup rute, grup WhatsApp, template pesan WhatsApp, cabut penerimaan, akun.
6. Pembagian bis, pindah bis, umumkan, QR di halaman status, manifest (Excel dan PDF).
7. Check-in: per bis, hadir semua, pindai QR.
8. Arsip, anonimisasi terjadwal, halaman pemeliharaan, panduan.

Tes yang harus ada (perilaku, bukan implementasi), diuji lewat seam HTTP dengan jam dan penyimpanan palsu:
- Alur ujung ke ujung: daftar → terima → tutup pendaftaran → buat pembagian → umumkan → check-in.
- Rute penuh lalu terbuka lagi; KK dobel; tolak lalu kirim ulang; umumkan sebelum ditutup; di luar jadwal; tutup manual; pengurangan kapasitas yang diblokir; pembagian yang diblokir saat masih ada menunggu; pindah bis melebihi kapasitas; cabut penerimaan (termasuk yang sudah hadir); hak akses per peran; isi log audit tanpa data pribadi; anonimisasi 90 hari; arsip.
- Logika murni: usia dari NIK (laki/perempuan, batas abad, ulang tahun tepat, balita tepat 2 tahun, 29 Februari, tanggal tidak valid, bukan 16 digit) dan algoritma pembagian (muat pas, terbesar dulu, tidak dipecah, sisa terpecah, balita tanpa kursi, deterministik).
- Data yang dikirim ke halaman tidak memuat NIK, nomor KK, atau nomor WhatsApp utuh di tempat yang tidak semestinya.

Keputusan yang perlu dibuat ulang di project baru (jangan diwarisi diam-diam): pembatasan laju login, kebijakan kata sandi, dan apakah 2FA admin diinginkan.
