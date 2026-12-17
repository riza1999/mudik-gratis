import { Head } from '@inertiajs/react';
import { CalendarClock, ChevronDown, MessageCircle, ShieldAlert } from 'lucide-react';
import type { ReactNode } from 'react';

import { Alert } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import LayoutPublik from '@/layouts/layout-publik';

type KontakBantuan = { teks: string; whatsapp: string } | null;

type Props = {
    pendaftaranBuka: boolean;
    maksPenumpang: number;
    batasUsiaBalita: number;
    kontakBantuan: KontakBantuan;
};

function Bagian({ id, nomor, judul, children }: { id: string; nomor?: number; judul: string; children: ReactNode }) {
    return (
        <section id={id} aria-labelledby={`${id}-judul`} className="scroll-mt-4">
            <Card>
                <CardContent className="space-y-3">
                    <h2 id={`${id}-judul`} className="flex items-center gap-3 text-xl font-bold">
                        {nomor && (
                            <span aria-hidden className="bg-primary text-primary-foreground flex size-8 shrink-0 items-center justify-center rounded-full text-base">
                                {nomor}
                            </span>
                        )}
                        <span>
                            {nomor && <span className="sr-only">Langkah {nomor}: </span>}
                            {judul}
                        </span>
                    </h2>
                    {children}
                </CardContent>
            </Card>
        </section>
    );
}

function Tanya({ id, tanya, children }: { id?: string; tanya: string; children: ReactNode }) {
    return (
        <details id={id} className="group scroll-mt-4 border-b last:border-b-0">
            <summary className="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 py-3 font-semibold [&::-webkit-details-marker]:hidden">
                {tanya}
                <ChevronDown aria-hidden className="size-5 shrink-0 transition-transform group-open:rotate-180" />
            </summary>
            <div className="space-y-2 pb-4">{children}</div>
        </details>
    );
}

function TombolWhatsApp({ kontak }: { kontak: NonNullable<KontakBantuan> }) {
    return (
        <Button asChild variant="aksi">
            <a href={`https://wa.me/${kontak.whatsapp}`} target="_blank" rel="noopener noreferrer">
                <MessageCircle aria-hidden data-icon="inline-start" />
                Chat WhatsApp {kontak.teks}
            </a>
        </Button>
    );
}

/** Kalimat penutup jawaban yang butuh petugas, dengan atau tanpa kontak bantuan. */
function HubungiPetugas({ kontak }: { kontak: KontakBantuan }) {
    return kontak ? (
        <p>
            Hubungi kontak bantuan lewat WhatsApp di{' '}
            <a href={`https://wa.me/${kontak.whatsapp}`} target="_blank" rel="noopener noreferrer" className="text-primary font-semibold underline">
                {kontak.teks}
            </a>
            .
        </p>
    ) : (
        <p>Hubungi Dinas Perhubungan Provinsi Kalimantan Tengah.</p>
    );
}

export default function Panduan({ pendaftaranBuka, maksPenumpang, batasUsiaBalita, kontakBantuan }: Props) {
    const balita = `di bawah ${batasUsiaBalita} tahun pada tanggal keberangkatan`;

    return (
        <LayoutPublik>
            <Head title="Panduan pendaftaran" />

            <div className="space-y-5">
                <a href="/" className="text-primary inline-flex min-h-11 items-center underline">
                    ← Beranda
                </a>
                <div className="space-y-2">
                    <h1 className="text-2xl font-bold">Panduan pendaftaran</h1>
                    <p>Ikuti langkah berikut dari persiapan sampai hari keberangkatan. Baca sampai selesai sebelum mengisi formulir.</p>
                </div>

                {pendaftaranBuka ? (
                    <Button asChild variant="aksi" size="lg" className="w-full sm:w-auto">
                        <a href="/daftar">Daftar sekarang</a>
                    </Button>
                ) : (
                    <Alert variant="peringatan">
                        <CalendarClock aria-hidden />
                        <p className="font-semibold">
                            Pendaftaran sedang tidak dibuka. Lihat jadwalnya di{' '}
                            <a href="/" className="underline">
                                beranda
                            </a>
                            . Anda tetap bisa menyiapkan dokumen dari sekarang.
                        </p>
                    </Alert>
                )}

                <Alert variant="bahaya">
                    <ShieldAlert aria-hidden />
                    <div className="space-y-1">
                        <p className="font-semibold">Mudik gratis tidak dipungut biaya apa pun.</p>
                        <p>
                            Petugas tidak pernah meminta uang, transfer, atau kode OTP. Status pendaftaran yang resmi hanya ada di halaman status
                            pendaftaran di situs ini.
                        </p>
                    </div>
                </Alert>

                <Bagian id="persiapan" nomor={1} judul="Siapkan dokumen">
                    <p>Sebelum membuka formulir, pastikan Anda punya:</p>
                    <ul className="list-disc space-y-1 pl-5">
                        <li>
                            <strong>Kartu Keluarga (KK)</strong> dan nomor KK (16 digit).
                        </li>
                        <li>
                            <strong>Foto atau scan KK</strong> yang jelas dan terbaca, format JPG, PNG, atau PDF, maksimal 5 MB.
                        </li>
                        <li>
                            <strong>Nama dan NIK setiap penumpang</strong>, persis seperti di KK. Semua penumpang harus tercantum di KK yang Anda
                            unggah.
                        </li>
                        <li>
                            <strong>Nomor WhatsApp aktif</strong>, misalnya 0812 3456 7890. Petugas bisa menghubungi Anda lewat nomor ini.
                        </li>
                        <li>
                            <strong>Alamat email aktif</strong> untuk menerima pemberitahuan, misalnya saat pendaftaran terkirim, diterima, ditolak,
                            penerimaan dicabut, atau nomor bis diumumkan.
                        </li>
                    </ul>
                    <p>
                        Satu KK hanya bisa mendaftar satu kali di setiap program, untuk 1 sampai {maksPenumpang} penumpang. Kalau keluarga besar Anda
                        memakai beberapa KK, setiap KK mendaftar sendiri.
                    </p>
                </Bagian>

                <Bagian id="formulir" nomor={2} judul="Isi formulir pendaftaran">
                    <p>Formulir terdiri dari 5 langkah. Anda bisa kembali ke langkah sebelumnya sebelum mengirim.</p>
                    <ol className="list-decimal space-y-2 pl-5">
                        <li>
                            <strong>Data pendaftar</strong>: nomor KK, nama Anda, nomor WhatsApp, dan email.
                        </li>
                        <li>
                            <strong>Rute</strong>: pilih tujuan dari Palangkaraya. Rute yang tertulis "Penuh" tidak bisa dipilih.
                        </li>
                        <li>
                            <strong>Penumpang</strong>: isi nama dan NIK setiap orang yang berangkat, termasuk Anda sendiri kalau ikut berangkat. Balita (
                            {balita}) tidak memakai kursi, tetapi tetap didaftarkan dan dihitung dalam batas {maksPenumpang} penumpang.
                        </li>
                        <li>
                            <strong>File KK</strong>: unggah foto atau scan KK. Foto yang besar diperkecil otomatis.
                        </li>
                        <li>
                            <strong>Periksa dan kirim</strong>: periksa lagi semua data, setujui pemrosesan data pribadi, lalu tekan{' '}
                            <strong>Kirim pendaftaran</strong>.
                        </li>
                    </ol>
                    <Alert variant="peringatan">
                        <p className="font-semibold">
                            Pendaftaran yang sudah dikirim tidak bisa dibatalkan atau diubah. Periksa nomor KK, NIK, dan rute sebelum mengirim.
                        </p>
                    </Alert>
                </Bagian>

                <Bagian id="kode" nomor={3} judul="Simpan kode pendaftaran">
                    <p>
                        Setelah terkirim, Anda dibawa ke halaman status yang menampilkan <strong>kode pendaftaran</strong> (8 huruf dan angka).
                    </p>
                    <p>
                        <strong>Simpan kode ini</strong>: tekan "Salin kode", tulis di kertas, atau ambil tangkapan layar. Hanya dengan kode ini Anda bisa
                        membuka status pendaftaran lewat tombol <a href="/status" className="text-primary underline">Cek status pendaftaran</a>.
                    </p>
                </Bagian>

                <Bagian id="verifikasi" nomor={4} judul="Tunggu verifikasi">
                    <p>
                        Petugas memeriksa KK dan data penumpang Anda. Selama diperiksa, statusnya <strong>Menunggu verifikasi</strong>. Cek halaman status
                        secara berkala.
                    </p>
                    <ul className="list-disc space-y-1 pl-5">
                        <li>
                            <strong>Diterima</strong>: kursi Anda sudah tercatat. Gabung grup WhatsApp rute Anda lewat tombol di halaman status untuk info keberangkatan, lalu tunggu pengumuman nomor bis.
                        </li>
                        <li>
                            <strong>Ditolak</strong>: alasannya tertulis di halaman status. Lihat langkah berikutnya.
                        </li>
                    </ul>
                </Bagian>

                <Bagian id="ditolak" nomor={5} judul="Kalau ditolak: perbaiki dan kirim ulang">
                    <p>
                        Baca alasan penolakan di halaman status, lalu tekan <strong>Perbaiki dan kirim ulang</strong>. Anda bisa mengganti data, penumpang,
                        rute, atau file KK.
                    </p>
                    <ul className="list-disc space-y-1 pl-5">
                        <li>Kirim ulang hanya bisa selama pendaftaran masih dibuka.</li>
                        <li>Nomor KK dan NIK harus diketik ulang. Email dan nomor WhatsApp dipakai lagi kecuali Anda ganti.</li>
                        <li>Setelah dikirim ulang, status kembali Menunggu verifikasi dan antrean Anda mulai dari belakang.</li>
                    </ul>
                </Bagian>

                <Bagian id="bis" nomor={6} judul="Tunggu pengumuman nomor bis">
                    <p>
                        Setelah pendaftaran ditutup, petugas membagi penumpang ke bis. Saat diumumkan, halaman status Anda menampilkan{' '}
                        <strong>nomor bis</strong> dan <strong>kode QR</strong>. Semua penumpang dalam satu pendaftaran selalu berada di bis yang sama.
                    </p>
                    <p>Simpan tangkapan layar QR atau cetak halamannya, supaya tetap bisa ditunjukkan walau sinyal lemah.</p>
                </Bagian>

                <Bagian id="berangkat" nomor={7} judul="Hari keberangkatan">
                    <ul className="list-disc space-y-1 pl-5">
                        <li>Lokasi dan jam kumpul diumumkan Dinas Perhubungan.</li>
                        <li>
                            Tunjukkan <strong>QR</strong> (di layar HP atau dicetak) kepada petugas check-in di bis Anda. Kalau QR tidak bisa dibuka, sebutkan
                            kode pendaftaran Anda.
                        </li>
                        <li>Hanya penumpang yang terdaftar yang bisa berangkat. Penumpang tidak bisa ditambah atau diganti di tempat.</li>
                    </ul>
                </Bagian>

                <section id="tanya-jawab" aria-labelledby="tanya-jawab-judul" className="scroll-mt-4">
                    <Card>
                        <CardContent>
                            <h2 id="tanya-jawab-judul" className="mb-2 text-xl font-bold">
                                Pertanyaan yang sering diajukan
                            </h2>
                            <Tanya id="kode-hilang" tanya="Kode pendaftaran saya hilang, bagaimana?">
                                <p>Kode tidak bisa dipulihkan lewat situs ini. Petugas bisa mencarikannya dari nomor KK dan nama pendaftar.</p>
                                <HubungiPetugas kontak={kontakBantuan} />
                            </Tanya>
                            <Tanya tanya="Bisakah saya membatalkan atau mengubah data setelah terkirim?">
                                <p>
                                    Tidak. Pendaftaran yang sudah dikirim tidak bisa dibatalkan, dan pendaftaran yang sudah diterima tidak bisa diubah. Data
                                    hanya bisa diperbaiki kalau pendaftaran ditolak, lewat kirim ulang.
                                </p>
                                <p>
                                    Kalau keluarga Anda batal berangkat, hubungi petugas supaya penerimaannya dicabut dan kursinya bisa dipakai
                                    keluarga lain. Tanpa itu, kursinya tetap tercatat atas nama Anda dan ditandai tidak hadir.
                                </p>
                                <HubungiPetugas kontak={kontakBantuan} />
                            </Tanya>
                            <Tanya tanya="Kenapa pendaftaran saya ditolak, dan apa yang harus saya lakukan?">
                                <p>
                                    Alasannya tertulis di halaman status, misalnya file KK tidak terbaca, ada penumpang yang tidak tercantum di KK, atau kuota
                                    rute sudah penuh. Perbaiki sesuai alasan itu lalu kirim ulang selama pendaftaran masih dibuka. Lihat{' '}
                                    <a href="#ditolak" className="text-primary underline">
                                        langkah 5
                                    </a>
                                    .
                                </p>
                            </Tanya>
                            <Tanya tanya='Rute yang saya mau tertulis "Penuh". Apakah masih ada harapan?'>
                                <p>
                                    Rute penuh berarti semua kursinya sudah terpakai oleh pendaftaran yang diterima. Kursi bisa bertambah kalau Dinas
                                    Perhubungan menambah bis, jadi cek beranda secara berkala selama pendaftaran dibuka.
                                </p>
                                <p>
                                    Pendaftaran yang masih menunggu verifikasi belum memesan kursi. Kursi baru terpakai saat pendaftaran diterima, jadi
                                    mendaftar lebih awal tidak menjamin kursi.
                                </p>
                            </Tanya>
                            <Tanya tanya="Apakah balita perlu didaftarkan? Apakah balita memakai kursi?">
                                <p>
                                    Ya, balita tetap didaftarkan sebagai penumpang dan dihitung dalam batas {maksPenumpang} penumpang. Balita ({balita}) tidak
                                    memakai kursi. Usia dihitung dari NIK.
                                </p>
                            </Tanya>
                            <Tanya tanya="Kapan nomor bis saya keluar?">
                                <p>
                                    Setelah pendaftaran ditutup dan petugas selesai membagi penumpang ke bis. Nomor bis dan QR muncul di halaman status Anda.
                                    Pemberitahuan juga bisa dikirim ke email Anda, tetapi bisa terlambat atau masuk folder spam, jadi cek halaman status
                                    secara berkala.
                                </p>
                            </Tanya>
                            <Tanya tanya={`Keluarga saya lebih dari ${maksPenumpang} orang, bagaimana?`}>
                                <p>
                                    Satu KK maksimal {maksPenumpang} penumpang dan hanya bisa mendaftar sekali di setiap program. Kalau anggota keluarga Anda
                                    tercantum di KK yang berbeda, setiap KK mendaftar sendiri. Kalau semuanya dalam satu KK, hanya {maksPenumpang} orang yang
                                    bisa ikut di program ini.
                                </p>
                            </Tanya>
                            <Tanya tanya="File KK saya terlalu besar atau gagal diunggah.">
                                <p>
                                    File harus JPG, PNG, atau PDF dan maksimal 5 MB. Foto JPG dan PNG yang besar diperkecil otomatis. Kalau masih gagal, foto
                                    ulang KK dengan resolusi kamera yang lebih rendah, atau kecilkan ukuran PDF-nya. Pastikan tulisan di KK tetap terbaca.
                                </p>
                            </Tanya>
                        </CardContent>
                    </Card>
                </section>

                <Bagian id="bantuan" judul="Butuh bantuan?">
                    {kontakBantuan ? (
                        <>
                            <p>Hubungi kontak bantuan Dinas Perhubungan lewat WhatsApp.</p>
                            <TombolWhatsApp kontak={kontakBantuan} />
                        </>
                    ) : (
                        <p>Hubungi Dinas Perhubungan Provinsi Kalimantan Tengah.</p>
                    )}
                </Bagian>
            </div>
        </LayoutPublik>
    );
}
