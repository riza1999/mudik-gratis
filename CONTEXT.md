# Konteks domain: Mudik Gratis

## Istilah

- **Program**: satu periode mudik gratis (nama, jadwal buka/tutup pendaftaran, satu tanggal keberangkatan). Hanya satu program aktif. Program lama diarsipkan hanya-baca tanpa file KK.
- **Jadwal pendaftaran**: rentang jadwal buka (termasuk) sampai jadwal tutup (tidak termasuk) di program aktif. Statusnya `belum dibuka`, `buka`, atau `ditutup`; formulir hanya bisa dikirim saat `buka`. Berbeda dari status pendaftaran.
- **Tutup manual**: admin menutup pendaftaran sebelum jadwal tutup. Bisa dibatalkan; setelah itu status kembali mengikuti jadwal.
- **Rute**: tujuan dari Palangkaraya. Ada empat rute tetap: Pangkalan Bun, Sampit, Buntok, Kuala Kurun.
- **Bis**: kendaraan dalam satu rute, dengan kapasitas kursi. Diatur admin.
- **Kuota**: total kursi semua bis dalam satu rute.
- **Pendaftar**: orang yang mengisi formulir. Tidak punya akun.
- **Pendaftaran**: satu pengajuan per nomor KK (satu nomor KK hanya boleh punya satu pendaftaran menunggu atau diterima per program, di rute mana pun; NIK tidak dicek dobel), berisi pendaftar, nomor WhatsApp, file KK, rute, dan 1 sampai 5 penumpang. Diidentifikasi dengan **kode pendaftaran**.
- **Kode pendaftaran**: 8 karakter acak (tanpa 0/O/1/I/L) yang menjadi satu-satunya akses pendaftar ke **halaman status**. Tidak berurutan dan tidak bisa ditebak.
- **Halaman status**: halaman publik `/status/{kode}` berisi status (dan alasan penolakan kalau ditolak), rute, dan penumpang beserta usianya. Tidak menampilkan nomor KK, NIK, atau nomor WhatsApp.
- **File KK**: foto atau scan KK (JPG, PNG, PDF, maksimal 5 MB) yang diunggah pendaftar. Disimpan terenkripsi di luar folder publik.
- **Persetujuan PDP**: pernyataan pemrosesan data pribadi (UU 27/2022) yang wajib disetujui sebelum formulir dikirim.
- **Penumpang**: orang yang berangkat, dicatat dengan nama dan NIK. Usia dihitung dari NIK per tanggal keberangkatan, dan dihitung ulang kalau admin mengubah tanggal itu.
- **Balita**: penumpang yang usianya (usia koreksi kalau ada, selain itu hasil hitung NIK) di bawah 2 tahun pada tanggal keberangkatan. Tidak memakai kursi, tetapi tetap dihitung dalam batas 5 penumpang.
- **Sisa kuota** (rute): kuota dikurangi kursi terpakai semua pendaftaran menunggu dan diterima (tidak pernah ditampilkan di bawah nol).
- **Penuh** (rute): sisa kuota nol, termasuk rute tanpa bis. Rute penuh tidak bisa dipilih di formulir, juga untuk pendaftaran yang hanya berisi balita. Bisa dipilih lagi setelah ada kursi kembali.
- **Kursi terpakai** (pendaftaran): jumlah penumpang dikurangi balita. Kursi terpakai sebuah rute adalah jumlahnya dari semua pendaftaran menunggu dan diterima di rute itu.
- **Status pendaftaran**: `menunggu`, `diterima`, `ditolak`, `dibatalkan`. Menunggu dan diterima mengurangi kuota. Di halaman status, `menunggu` tampil sebagai "Menunggu verifikasi".
- **Peran**: jenis akun berlogin: `admin`, `verifikator`, atau `petugas check-in`. Setiap peran hanya membuka halamannya sendiri (`/admin`, `/verifikator`, `/checkin`).
- **Akun**: login milik satu orang dengan satu peran. Admin membuat, menonaktifkan, dan mengganti kata sandi akun verifikator dan petugas check-in. Akun admin pertama dibuat dengan perintah `admin:buat`.
- **Admin**: mengatur program, bis, akun, dan pembagian.
- **Verifikator**: memeriksa KK dan memutuskan terima atau tolak (alasan wajib), dan boleh mengoreksi usia penumpang.
- **Antrean**: pendaftaran berstatus menunggu di program aktif, per rute, dari yang paling lama **diajukan** (pertama kali atau kirim ulang terakhir; kirim ulang masuk ke belakang).
- **Kirim ulang**: pendaftar memperbaiki pendaftaran yang ditolak (data, penumpang, rute, file KK) dari halaman status, selama pendaftaran buka. Status kembali menunggu, kuota dan aturan satu KK dicek lagi, dan usia koreksi lama hilang karena penumpang diganti. Nomor KK, NIK, dan WhatsApp harus diketik ulang; yang lama hanya ditampilkan tersamar.
- **Pembatalan**: pendaftar membatalkan pendaftaran menunggu, ditolak, atau diterima dari halaman status, selama pendaftaran buka. Kursinya kembali ke kuota. Pendaftaran yang dibatalkan tidak bisa dikirim ulang, tetapi nomor KK-nya boleh mendaftar lagi.
- **Alasan penolakan**: satu alasan standar (mis. file KK tidak terbaca) ditambah keterangan bebas dari verifikator; wajib ada keterangan kalau memilih "Lainnya". Tampil apa adanya di halaman status.
- **Usia koreksi**: usia yang ditetapkan verifikator kalau hasil hitung NIK salah. Kalau ada, menggantikan usia hasil hitung untuk balita, kursi terpakai, dan tampilan, dan tidak ikut dihitung ulang saat tanggal keberangkatan berubah. Koreksi yang membuat balita memakai kursi ditolak kalau rute penuh.
- **Pembagian**: penempatan pendaftaran yang diterima ke bis. Dibuat admin, bisa diulang dan diubah manual sebelum **diumumkan**.
- **Umumkan**: mengunci pembagian dan menampilkan nomor bis di halaman status.
- **Petugas check-in**: menandai penumpang `hadir` atau `tidak hadir` pada hari keberangkatan.
- **Dasbor**: ringkasan per rute untuk admin di program aktif: pendaftar (jumlah pendaftaran, satu per KK), menunggu, diterima, ditolak, dibatalkan, kursi terpakai, kuota, dan kuota tersisa. Di tabel admin, status `menunggu` ditulis singkat "Menunggu".
- **Tautan WhatsApp**: tombol `wa.me/62...` di detail pendaftaran admin. Hanya membuka percakapan; tidak ada pesan yang terisi atau terkirim otomatis.
- **Log audit**: catatan setiap aksi admin dan verifikator (pengguna, waktu, aksi, objek, ringkasan perubahan), termasuk login semua peran dan pembukaan file KK. Tidak memuat data pribadi. Hanya bisa dibaca admin dan tidak bisa diubah atau dihapus dari aplikasi. Lihat ADR 0003.
- **Manifest**: daftar penumpang per bis (nama, usia, NIK disamarkan sebagian), bisa diekspor ke Excel/PDF.
