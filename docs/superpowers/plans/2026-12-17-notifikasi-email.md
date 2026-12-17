# Notifikasi Email Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Pendaftar wajib mengisi email dan menerima lima jenis notifikasi otomatis yang bisa dimatikan admin.

**Architecture:** Setiap peristiwa memanggil satu pintu, `NotifikasiEmail::kirim()`, sesudah transaksinya selesai. Pintu itu memasukkan job yang hanya berisi id pendaftaran dan jenis ke queue database; saat dijalankan, job membaca ulang data, lalu mengirim satu Mailable Markdown lewat mailer `failover` SMTP.

**Tiket:** Task 1 sampai 7 berurutan sama dengan riza1999/mudik-gratis#42 sampai #48.

**Tech Stack:** Laravel 13 (Mail Markdown, queue database), Inertia + React + shadcn/ui, PHPUnit.

**Spec:** [riza1999/mudik-gratis#41](https://github.com/riza1999/mudik-gratis/issues/41), dengan [CONTEXT.md](../../../CONTEXT.md) (istilah **Notifikasi email**, **Kirim ulang**, **Halaman status**, **Anonimisasi**) dan [ADR 0006](../../adr/0006-email-lewat-antrean-dan-failover-smtp.md).

## Global Constraints

- Bahasa kode, komentar, teks layar, dan pesan commit: Bahasa Indonesia, mengikuti istilah `CONTEXT.md`.
- Pakai `npm`, jangan `pnpm`. Tanpa dependensi Composer atau npm baru.
- Email wajib, diketik sekali, tanpa verifikasi; satu email boleh dipakai beberapa KK; maksimal 254 karakter.
- Lima jenis: `terkirim`, `diterima`, `ditolak`, `dicabut`, `bis_diumumkan`. Bawaan semua aktif, berlaku untuk semua program; yang terlewat saat mati tidak dikirim menyusul.
- Isi email tanpa NIK, nomor KK, nomor WhatsApp, dan tanpa gambar QR. Teks tetap, tidak bisa diubah dari aplikasi.
- Kegagalan email tidak boleh menggagalkan pendaftaran, keputusan, pencabutan, atau pengumuman.
- Log audit tidak memuat alamat email (ADR 0003).
- Pendaftaran lama tanpa email tidak dikirimi apa pun.
- Penyedia: Amazon SES, Resend, Mailgun (urutan failover), semua SMTP dari `.env`; Mailtrap hanya uji coba.
- Tes mengikuti `tests/README.md`: seam HTTP, jam palsu, `assertInertia`. Email diperiksa dari yang keluar (`Mail::fake`); jangan memanggil job atau merender Mailable di luar alur HTTP. Satu-satunya pengecualian: tes konfigurasi (Task 7).

## Review Focus

1. Nama pendaftar atau alasan berisi sintaks Markdown/HTML (`[klik](http://jahat)`): tampil sebagai teks, bukan tautan (Task 2). Penting karena email dikirim ke alamat yang diketik siapa saja.
2. Job tertunda, status sudah berubah (mis. ditolak lalu kirim ulang sebelum worker jalan): email basi tidak dikirim (Task 4).
3. Server email mati atau queue gagal diisi: permintaan tetap berhasil (Task 2).
4. Pengumuman ratusan penerima, sebagian tanpa email atau alamatnya ditolak: yang lain tetap terkirim (Task 5).
5. Data dianonimkan sementara job masih antre atau gagal: tidak ada email terkirim dan job gagal dibersihkan (Task 2 dan 7).

## Struktur berkas

| Berkas | Tanggung jawab |
|---|---|
| `app/Enums/JenisNotifikasi.php` | Lima jenis (Task 2); label dan aktif/mati (Task 3) |
| `app/Support/NotifikasiEmail.php` | Satu pintu pengiriman |
| `app/Jobs/KirimNotifikasiEmail.php` | Baca ulang, cek masih relevan, kirim |
| `app/Mail/EmailPendaftaran.php` | Subjek, data tampil, pembersihan Markdown |
| `resources/views/mail/{terkirim,diterima,ditolak,dicabut,bis-diumumkan}.blade.php` | Teks email |
| `app/Http/Controllers/Admin/NotifikasiController.php`, `resources/js/pages/admin/notifikasi.tsx` | Saklar |

---

### Task 1: Email di pendaftaran

**Files:**
- Create: `database/migrations/2026_12_17_000001_add_email_to_pendaftaran_table.php`, `tests/Feature/EmailPendaftarTest.php`
- Modify: `app/Models/Pendaftaran.php`, `app/Support/PengajuanPendaftaran.php`, `app/Support/Samarkan.php`, `app/Support/ArsipProgram.php`, `app/Http/Controllers/PendaftaranController.php`, `app/Http/Controllers/StatusController.php`, `resources/js/pages/pendaftaran/formulir.tsx`, `resources/js/pages/status/lihat.tsx`, `resources/js/pages/panduan.tsx`, `database/seeders/DataDummySeeder.php`
- Modify (isian tes perlu `email`): `tests/Concerns/PendaftaranTerbuka.php`, `tests/Feature/{TutupRuteTest,CaptchaTest,KirimUlangTest,RuteProgramTest}.php`

**Interfaces:**
- Produces: kolom `pendaftaran.email` (`string(254)`, nullable, ada di `$fillable`); `Samarkan::email(string $email): string`; `PengajuanPendaftaran::validasi(Request $request, Program $program, ?Pendaftaran $semula = null): array` (menggantikan `bool $fileKkWajib`; file KK wajib kalau `$semula === null`); isian tes bawaan `'email' => 'siti@example.test'`.

- [ ] **Step 1: Buat cabang dan commit dokumen desain**

```bash
git switch -c fitur/notifikasi-email
git add CONTEXT.md docs/adr/0006-email-lewat-antrean-dan-failover-smtp.md docs/superpowers/plans/2026-12-17-notifikasi-email.md
git commit -m "Catat desain notifikasi email"
```

- [ ] **Step 2: Tulis tes yang gagal** di `EmailPendaftarTest` (`use PendaftaranTerbuka, HalamanStatus, HalamanAdmin`; `setUp` memanggil `siapkanPendaftaranTerbuka()`)

```php
public function test_email_wajib_dan_harus_berbentuk_alamat(): void
{
    foreach (['', 'siti', 'siti@', 'siti@localhost'] as $salah) {
        $this->daftar(['email' => $salah])->assertSessionHasErrors('email');
    }
}

public function test_email_tampil_tersamar_di_halaman_status(): void
{
    $kode = $this->kodeDari($this->daftar(['email' => '  siti@example.test ']));

    $this->assertSame('s***@example.test', $this->halamanStatus($kode)['email']);
    $this->assertTanpaDataPribadi($this->get("/status/{$kode}"), 'siti@example.test');
}

public function test_satu_email_boleh_untuk_dua_kk(): void
{
    $this->kodeDari($this->daftar());
    $this->kodeDari($this->daftar(['nomor_kk' => '6271010101090002']));
}
```

Tambahkan juga:
- `test_kirim_ulang_memakai_email_dan_whatsapp_lama_kalau_dikosongkan`: tolak, kirim ulang dengan `email => ''`, `nomor_whatsapp => ''`, tanpa galat; detail admin masih menampilkan `081234567890`, halaman status masih `s***@example.test`.
- `test_kirim_ulang_bisa_mengganti_email`: `email => 'baru@example.test'` → status `b***@example.test`.
- `test_kirim_ulang_pendaftaran_lama_tanpa_email_wajib_mengisinya`: set `email` null langsung di model (tidak bisa dibuat lewat HTTP), kirim ulang tanpa email → galat `email`.
- `test_formulir_kirim_ulang_hanya_menerima_email_tersamar`: `formulirKirimUlang($kode)['semula']['emailSamar'] === 's***@example.test'`, dan `assertTanpaDataPribadi` untuk alamat lengkap.
- Di `AnonimisasiTest::assertDianonimkan`: `assertNull($this->halamanStatus($this->kode)['email'])` dan `'siti@example.test'` masuk daftar `assertTanpaDataPribadi`.

- [ ] **Step 3: Jalankan**, harapkan FAIL (kolom dan aturan belum ada)

Run: `php artisan test tests/Feature/EmailPendaftarTest.php`

- [ ] **Step 4: Implementasi server**
  - Aturan: `'email' => ['required', 'string', 'email:rfc,filter', 'max:254']`, pesan `'email.required' => 'Email wajib diisi.'`, `'email.email' => 'Email tidak valid. Contoh: nama@gmail.com.'`. `IsianPendaftaran` mendapat `email: string`.
  - Sebelum validasi: kalau `$semula` ada dan isian `email` atau `nomor_whatsapp` kosong, pakai nilai tersimpan `$semula` (kalau ada).
  - `simpan()` menyimpan `email`; `ArsipProgram::anonimkan` mengisi `null`.
  - `Samarkan::email`: huruf pertama + `***` + `@domain` (selalu tiga bintang).
  - Props: formulir `semula.emailSamar` (`?string`), status `email` (`?string`, tersamar).
  - Seeder: `"pendaftar{$urut}@example.test"`.

- [ ] **Step 5: Implementasi formulir**
  - Isian `email` (`type="email"`, `autoComplete="email"`, label `Email`) di langkah 0, di bawah nomor WhatsApp; masuk `langkahUntuk`. Periksa di browser: `/^[^\s@]+@[^\s@]+\.[^\s@]+$/` dengan pesan yang sama seperti server.
  - Kirim ulang: email dan WhatsApp tampil sebagai "Email: s***@example.test" dengan tombol **Ganti** yang memunculkan isiannya (tombol **Batal** mengosongkan lagi). Selama tidak diganti, pemeriksaan browser dilewati dan ringkasan menulis "(tetap)". Kalau `emailSamar` null, isian langsung tampil. Nomor KK dan NIK tetap diketik ulang.
  - Teks PDP: "Data yang Anda isi (nomor KK, nama, NIK, nomor WhatsApp, email, dan file KK) …" dan paragraf baru: "Pemberitahuan dikirim lewat layanan email pihak ketiga di luar Dinas Perhubungan, yang bisa berada di luar Indonesia. Layanan itu menerima alamat email dan isi pemberitahuan, tanpa nomor KK, NIK, atau file KK."
  - `status/lihat.tsx`: di kartu Rute dan Penumpang, baris "Email" berisi alamat tersamar kalau ada.

- Panduan (dikerjakan bersama Step 5): bullet persiapan "**Alamat email aktif** untuk menerima pemberitahuan."; langkah formulir 1 menyebut email; bagian kirim ulang: "Nomor KK dan NIK harus diketik ulang. Email dan nomor WhatsApp dipakai lagi kecuali Anda ganti."

- [ ] **Step 6: Verifikasi**

Run: `composer test && composer typecheck && npm run typecheck && npm run build`
Expected: semua lulus. Lalu cek di browser: daftar baru dan kirim ulang (tombol Ganti/Batal) di layar ponsel.

- [ ] **Step 7: Commit** `Wajibkan email di pendaftaran`

---

### Task 2: Pengiriman dan email "pendaftaran terkirim"

**Files:**
- Create: `app/Enums/JenisNotifikasi.php`, `app/Support/NotifikasiEmail.php`, `app/Jobs/KirimNotifikasiEmail.php`, `app/Mail/EmailPendaftaran.php`, `resources/views/mail/terkirim.blade.php`, `lang/id.json`, `tests/Feature/NotifikasiEmailTest.php`
- Modify: `app/Support/PengajuanPendaftaran.php`

**Interfaces:**
- Consumes: `pendaftaran.email`.
- Produces:
  - `enum JenisNotifikasi: string { Terkirim = 'terkirim'; Diterima = 'diterima'; Ditolak = 'ditolak'; Dicabut = 'dicabut'; BisDiumumkan = 'bis_diumumkan'; }`.
  - `NotifikasiEmail::kirim(JenisNotifikasi $jenis, Pendaftaran $pendaftaran, bool $kirimUlang = false): void` — diam kalau email kosong; selain itu dispatch job; semua galat di-`report()`, tidak dilempar. **Dipanggil di luar transaksi.**
  - `KirimNotifikasiEmail(public int $pendaftaranId, public JenisNotifikasi $jenis, public bool $kirimUlang = false)`, `ShouldQueue`, `$tries = 5`, `backoff(): [60, 300, 900, 3600]`, `failed()` menulis `Log::error` berisi kode dan jenis saja.
  - `EmailPendaftaran(public Pendaftaran $pendaftaran, public JenisNotifikasi $jenis, public bool $kirimUlang = false)` (bukan `ShouldQueue`; job yang mengantre), view `mail.{jenis, "_" jadi "-"}`, `static polos(string $teks): string`.

- [ ] **Step 1: Tes yang gagal** (pakai `Mail::fake()`; `QUEUE_CONNECTION=sync` di `phpunit.xml`)

```php
public function test_pendaftaran_dan_kirim_ulang_mengirim_email(): void
// daftar → Mail::assertSent(EmailPendaftaran::class, hasTo('siti@example.test') && jenis Terkirim);
// render memuat kode, url("/status/{$kode}"), "Sampit"; tidak memuat '6271010101090001', '6271014505900002', '81234567890'.
// tolak lalu kirim ulang → email kedua subjek "Perbaikan pendaftaran diterima — {$kode}".

public function test_nama_berisi_markdown_dan_html_tidak_menjadi_tautan(): void
{
    // daftar lewat HTTP dengan nama_pendaftar = '[klik](http://jahat.test) <a href="http://jahat.test">x</a>'
    // Mail::assertSent, lalu di callback: assertStringNotContainsString('href="http://jahat.test"', $mail->render())
}

public function test_server_email_mati_tidak_menggagalkan_pendaftaran(): void
// tanpa Mail::fake: config(['mail.default' => 'smtp', 'mail.mailers.smtp.port' => 1]);
// kodeDari($this->daftar()) berhasil, halaman status terbuka.

public function test_email_yang_masih_antre_tidak_dikirim_sesudah_anonimisasi(): void
// config(['queue.default' => 'database']); daftar; travelTo('2027-06-05 00:30'); artisan program:anonimkan;
// artisan queue:work --stop-when-empty → Mail::assertNothingSent().
```

- [ ] **Step 2: Jalankan**, FAIL. Run: `php artisan test tests/Feature/NotifikasiEmailTest.php`
- [ ] **Step 3: Implementasi**
  - `PengajuanPendaftaran::ajukan` memanggil `NotifikasiEmail::kirim(JenisNotifikasi::Terkirim, $pendaftaran, $semula !== null)` sebelum `return`.
  - `polos()`: ganti baris baru dengan spasi, lalu beri backslash pada `\ ` * _ [ ]`. HTML sudah di-escape `{{ }}`. Semua nilai dari pengguna di view lewat `polos()`.
  - View memakai `<x-mail::message>` tanpa indentasi (indentasi menjadi blok kode). Subjek dan teks:

Subjek: `Pendaftaran diterima sistem — {kode}`, atau untuk kirim ulang `Perbaikan pendaftaran diterima — {kode}` (menurut `$kirimUlang`).

```blade
<x-mail::message>
# Halo Bapak/Ibu {{ $nama }},

{{ $kirimUlang ? 'Perbaikan pendaftaran Anda sudah kami terima.' : 'Pendaftaran Anda sudah kami terima.' }} Statusnya **Menunggu verifikasi**; pendaftaran ini belum memesan kursi.

**Program:** {{ $program }}<br>
**Rute:** Palangkaraya → {{ $rute }}<br>
**Kode pendaftaran:** {{ $kode }}

<x-mail::button :url="$urlStatus">
Cek status pendaftaran
</x-mail::button>

Simpan kode pendaftaran Anda. Jangan teruskan email ini kepada orang lain.

Dinas Perhubungan Provinsi Kalimantan Tengah
</x-mail::message>
```

  - `lang/id.json`: `{"All rights reserved.": "Hak cipta dilindungi."}`.
- [ ] **Step 4: Verifikasi** `composer test && composer typecheck`. Lalu render satu email di lokal (`MAIL_MAILER=log`, `php artisan queue:work --once`) dan periksa HTML-nya di browser pada lebar ponsel.
- [ ] **Step 5: Commit** `Kirim email saat pendaftaran terkirim`

---

### Task 3: Saklar notifikasi

**Files:**
- Create: `database/migrations/2026_12_17_000002_create_notifikasi_email_mati_table.php` (`jenis` string primary), `app/Http/Controllers/Admin/NotifikasiController.php`, `resources/js/pages/admin/notifikasi.tsx`, `tests/Feature/SaklarNotifikasiTest.php`
- Modify: `app/Enums/JenisNotifikasi.php`, `app/Support/NotifikasiEmail.php`, `routes/web.php`, `app/Enums/AksiAudit.php`, `resources/js/layouts/layout-admin.tsx`

**Interfaces:**
- Consumes: `JenisNotifikasi`, `NotifikasiEmail::kirim` (Task 2).
- Produces: `JenisNotifikasi` mendapat `label(): string`, `aktif(): bool`, `atur(bool $aktif): void` (baris di tabel berarti mati). `kirim()` juga diam kalau jenisnya mati.
- Rute: `GET /admin/notifikasi` (props `daftar: list<{jenis, label, aktif}>`), `PUT /admin/notifikasi/{jenis}` dengan `aktif` boolean.
- Label: "Pendaftaran terkirim", "Pendaftaran diterima", "Pendaftaran ditolak", "Penerimaan dicabut", "Pengumuman nomor bis".

- [ ] **Step 1: Tes yang gagal**
  - `test_jenis_mati_tidak_mengirim_dan_tidak_menyusul`: matikan "Pendaftaran terkirim" lewat PUT, daftar → `Mail::assertNothingSent()`; nyalakan lagi → tetap tidak ada.
  - `test_semua_jenis_aktif_secara_bawaan`: lima baris, semua `aktif === true`, urutan seperti enum.
  - `test_admin_mematikan_dan_menyalakan_dan_tercatat`: PUT `aktif=0` → `false`; log memuat "Ubah notifikasi email", objek "Notifikasi Pendaftaran diterima", ringkasan "aktif → mati".
  - `test_tanpa_perubahan_tidak_dicatat`.
  - `test_jenis_tak_dikenal_404`.
  - `test_hanya_admin`: verifikator dan petugas check-in mendapat 403 di GET dan PUT.
- [ ] **Step 2: Jalankan**, FAIL. Run: `php artisan test tests/Feature/SaklarNotifikasiTest.php`
- [ ] **Step 3: Implementasi.** `AksiAudit::UbahNotifikasi = 'ubah_notifikasi'` (label "Ubah notifikasi email"), dicatat dalam transaksi yang sama. Halaman memakai `components/ui/switch.tsx`, satu baris per jenis, menu "Notifikasi email" sebelum "Log audit". Di bawah judul: "Berlaku untuk semua program. Email yang terlewat saat dimatikan tidak dikirim menyusul."
- [ ] **Step 4: Verifikasi** `composer test && composer typecheck && npm run typecheck && npm run build`, lalu cek saklar di browser (termasuk dengan keyboard).
- [ ] **Step 5: Commit** `Admin bisa mengaktifkan atau mematikan notifikasi email`

---

### Task 4: Email diterima, ditolak, dan dicabut

**Files:**
- Create: `resources/views/mail/{diterima,ditolak,dicabut}.blade.php`, `tests/Feature/EmailKeputusanTest.php`
- Modify: `app/Http/Controllers/Verifikator/VerifikasiController.php` (`putuskan`, sesudah `$berubah > 0`, dengan model yang sudah di-`refresh()`), `app/Http/Controllers/Admin/PendaftaranController.php` (`cabut`), `app/Jobs/KirimNotifikasiEmail.php`, `app/Mail/EmailPendaftaran.php`

**Interfaces:**
- Consumes: Task 2.
- Produces: job melewati email yang tidak lagi cocok: `diterima` dan `bis_diumumkan` butuh status Diterima; `ditolak` butuh Ditolak tanpa `penerimaan_dicabut`; `dicabut` butuh Ditolak dengan `penerimaan_dicabut`; `terkirim` selalu cocok.

- [ ] **Step 1: Tes yang gagal**
  - `test_verifikator_dan_admin_menerima_mengirim_email_diterima`: satu email per keputusan; memuat link grup WhatsApp hanya kalau sudah diisi.
  - `test_ditolak_memuat_alasan_dan_ajakan_kirim_ulang`: memuat "File KK tidak terbaca atau buram." dan "mengirim ulang sebelum 28 Februari 2027 16.00 WIB".
  - `test_ditolak_setelah_pendaftaran_ditutup_tidak_mengajak_kirim_ulang`: memuat "Masa pendaftaran sudah ditutup".
  - `test_dicabut_memakai_jenis_sendiri`: subjek "Penerimaan dicabut — {kode}"; untuk `tidak_jadi_berangkat` tidak memuat "Mohon maaf".
  - `test_keputusan_yang_gagal_tidak_mengirim` (versi basi). Kalau Task 3 sudah selesai, tambahkan `test_saklar_per_jenis` di `SaklarNotifikasiTest` (mematikan Ditolak tidak mematikan Dicabut).
  - `test_email_basi_tidak_dikirim`: `config(['queue.default' => 'database'])`, tolak, kirim ulang, lalu `artisan queue:work --stop-when-empty` → tidak ada email jenis Ditolak; email Terkirim tetap terkirim.
- [ ] **Step 2: Jalankan**, FAIL. Run: `php artisan test tests/Feature/EmailKeputusanTest.php`
- [ ] **Step 3: Implementasi.** Kerangka view seperti Task 2 (sapaan, Program/Rute/Kode, tombol status, penutup). Isi yang berbeda:

| Jenis | Subjek | Paragraf utama |
|---|---|---|
| diterima | `Pendaftaran diterima — {kode}` | "Selamat, pendaftaran Anda **DITERIMA**." + "Berangkat: {tanggal}" + "Jumlah penumpang: {n} orang" + "Nomor bis akan diumumkan setelah pembagian bis selesai." + (kalau ada) "Gabung grup WhatsApp rute Anda: {link}" |
| ditolak | `Pendaftaran belum dapat diterima — {kode}` | "Mohon maaf, pendaftaran Anda belum dapat kami terima." + "**Alasan:** {alasan}" + ajakan |
| dicabut | `Penerimaan dicabut — {kode}` | "Mohon maaf, penerimaan pendaftaran Anda **DICABUT**." + "**Alasan:** {alasan}" + ajakan. Kalau alasan diawali label `TidakJadiBerangkat`: "Sesuai permintaan Anda (tidak jadi berangkat), penerimaan pendaftaran Anda sudah kami cabut." + keterangan |

Ajakan: kalau `bisaDikirimUlang()`: "Anda bisa memperbaiki data atau memilih rute lain, lalu mengirim ulang sebelum {j F Y H.i} WIB lewat halaman status." Selain itu: "Masa pendaftaran sudah ditutup, sehingga pendaftaran tidak bisa dikirim ulang."

- [ ] **Step 4: Verifikasi** `composer test && composer typecheck`
- [ ] **Step 5: Commit** `Kirim email hasil verifikasi dan pencabutan`

---

### Task 5: Email pengumuman nomor bis

**Files:**
- Create: `resources/views/mail/bis-diumumkan.blade.php`, `tests/Feature/EmailPengumumanTest.php`
- Modify: `app/Http/Controllers/Admin/PembagianController.php` (`umumkan`), `app/Mail/EmailPendaftaran.php`, `resources/js/pages/panduan.tsx`

**Interfaces:**
- Consumes: `NotifikasiEmail::kirim`, `$this->diterima($program, $rute)`, `Pendaftaran::nomorBisDiumumkan()`.

- [ ] **Step 1: Tes yang gagal** (`use PembagianSampit`)
  - `test_umumkan_mengirim_nomor_bis_ke_setiap_keluarga_diterima`: dua keluarga → dua email jenis BisDiumumkan, masing-masing memuat nomor bisnya; yang ditolak dan rute lain tidak dikirimi.
  - `test_pendaftaran_tanpa_email_dilewati`: satu keluarga di-set `email` null; yang lain tetap terkirim.
  - `test_umumkan_yang_ditolak_tidak_mengirim` (pendaftaran belum ditutup).
  - `test_server_email_mati_tidak_menggagalkan_umumkan`.
- [ ] **Step 2: Jalankan**, FAIL. Run: `php artisan test tests/Feature/EmailPengumumanTest.php`
- [ ] **Step 3: Implementasi.** Sesudah transaksi `umumkan`, panggil `kirim()` untuk tiap pendaftaran diterima di rute itu. Subjek `Nomor bis Anda: {nomor} — {kode}`. Paragraf: "Pembagian bis sudah diumumkan." + "**Nomor bis: {nomor}**" + "Berangkat: {tanggal}" + "Buka halaman status untuk menampilkan QR check-in." Kalau nomor bis null saat job jalan, job melewatinya. Panduan, jawaban "Kapan nomor bis saya keluar?": ganti "Tidak ada pemberitahuan otomatis…" dengan "Kami juga mengirim pemberitahuan ke email Anda. Periksa folder spam, dan jadikan halaman status sebagai acuan."
- [ ] **Step 4: Verifikasi** `composer test && composer typecheck`
- [ ] **Step 5: Commit** `Kirim email pengumuman nomor bis`

---

### Task 6: Admin melihat dan memperbaiki email

**Files:**
- Modify: `routes/web.php`, `app/Http/Controllers/Admin/PendaftaranController.php`, `app/Enums/AksiAudit.php`, `resources/js/pages/admin/pendaftaran.tsx`
- Test: `tests/Feature/PendaftaranAdminTest.php`

**Interfaces:**
- Produces: `PUT /admin/pendaftaran/{pendaftaran}/email` → `ubahEmail()`; props detail `pendaftaran.email: ?string`, `pendaftaran.emailBisaDiubah: bool` (program belum diarsipkan).

- [ ] **Step 1: Tes yang gagal**: detail menampilkan `siti@example.test`; PUT `baru@example.test` mengubahnya; log memuat "Ubah email pendaftar" dan `Pendaftaran {kode}` tetapi tidak memuat alamat lama atau baru; alamat salah → galat `email`; alamat sama → tidak dicatat; program diarsipkan → 404; verifikator → 403; mengubah email tidak mengirim apa pun.
- [ ] **Step 2: Jalankan**, FAIL. Run: `php artisan test tests/Feature/PendaftaranAdminTest.php`
- [ ] **Step 3: Implementasi.** Aturan sama dengan Task 1; `Program::kunciBelumDiarsipkan` dalam transaksi; `AksiAudit::UbahEmail = 'ubah_email'` (label "Ubah email pendaftar", ringkasan null). Di halaman: baris "Email" di bawah Nomor WhatsApp dengan tombol **Ubah** yang membuka isian dan tombol **Simpan**/**Batal**; "(belum ada)" kalau null, "(dihapus)" di program yang sudah dianonimkan.
- [ ] **Step 4: Verifikasi** `composer test && composer typecheck && npm run typecheck && npm run build`, lalu cek di browser.
- [ ] **Step 5: Commit** `Admin bisa memperbaiki email pendaftar`

---

### Task 7: Worker dan failover di server

**Files:**
- Modify: `config/mail.php`, `.env.example`, `routes/console.php`, `docs/deploy-vm-linux.md`, `README.md`
- Test: `tests/Feature/KonfigurasiEmailTest.php`

**Interfaces:**
- Produces: `.env` `MAIL_PENYEDIA=ses,resend,mailgun` dan per penyedia `MAIL_{NAMA}_HOST`, `_PORT` (bawaan 587), `_USERNAME`, `_PASSWORD`; mailer `ses`, `resend`, `mailgun`, `mailtrap` semuanya `transport => smtp`; mailer `failover.mailers` = isi `MAIL_PENYEDIA` yang `HOST`-nya terisi, urutannya dipertahankan; `retry_after => 60`.

- [ ] **Step 1: Tes yang gagal** (atur env lewat `Illuminate\Support\Env::getRepository()->set()`, lalu `require config_path('mail.php')`, kembalikan sesudahnya)
  - urutan bawaan `['ses', 'resend', 'mailgun']` saat ketiga host terisi;
  - hanya `['resend']` saat hanya Resend terisi;
  - `MAIL_PENYEDIA=mailtrap` → `['mailtrap']`;
  - jadwal memuat `queue:prune-failed --hours=720`.
- [ ] **Step 2: Jalankan**, FAIL. Run: `php artisan test tests/Feature/KonfigurasiEmailTest.php`
- [ ] **Step 3: Implementasi**
  - Ganti mailer bawaan `ses`/`resend` (transport API, butuh SDK) dengan versi SMTP; hapus `log` dari daftar `failover` supaya kegagalan tidak dianggap terkirim.
  - `routes/console.php`: `Schedule::command('queue:prune-failed --hours=720')->daily();` (galat gagal bisa memuat alamat email).
  - `.env.example`: `MAIL_MAILER=log` tetap; tambahkan variabel di atas dalam keadaan kosong, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME="Mudik Gratis"`.
  - Deploy: hapus kalimat "Aplikasi tidak memakai queue"; Supervisor menjadi wajib dengan program `mudik-queue` (`php8.4 artisan queue:work --tries=5 --max-time=3600`, user `www-data`, `autorestart`); `.env` produksi (`MAIL_MAILER=failover`, penyedia, `APP_URL` benar karena dipakai tautan di email); verifikasi domain SPF/DKIM di tiap penyedia; `php artisan queue:restart` di "Update berikutnya"; baris "Kalau ada masalah": email tidak terkirim → `supervisorctl status`, `php artisan queue:failed`.
  - README: cara menjalankan `php artisan queue:work` di lokal dan uji dengan Mailtrap.
- [ ] **Step 4: Verifikasi** `composer test && composer typecheck && npm run typecheck && npm run build`. Lalu, kalau kredensial Mailtrap sudah diisi pengguna di `.env` lokal, jalankan alur daftar → terima → umumkan dengan `queue:work` dan periksa kelima email di Mailtrap. Tanpa kredensial, catat bahwa pengiriman SMTP sungguhan belum diuji.
- [ ] **Step 5: Commit** `Siapkan pengiriman email di server`
