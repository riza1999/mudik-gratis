import { Head, useForm, usePage } from '@inertiajs/react';
import { CircleX, Plus, Trash2, TriangleAlert } from 'lucide-react';
import { useEffect, useRef, useState, type ComponentProps, type FormEvent, type ReactNode } from 'react';

import WidgetTurnstile from '@/components/turnstile';
import { Alert } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import LayoutPublik from '@/layouts/layout-publik';
import { BATAS_FILE_KK, kompresKk, perluDikompres, ukuran } from '@/lib/kompres-kk';

type Rute = { id: number; nama: string; penuh: boolean; ditutup: boolean; teksKuota: string };

const bisaDipilih = (r: Rute) => !r.penuh && !r.ditutup;

/** Data pendaftaran ditolak yang diperbaiki. Nomor KK, NIK, WhatsApp, dan email lama sudah disamarkan di server. */
type Semula = {
    kode: string;
    alasanPenolakan: string;
    namaPendaftar: string;
    ruteId: number;
    nomorKkSamar: string;
    whatsappSamar: string;
    /** null untuk pendaftaran sebelum email diwajibkan. */
    emailSamar: string | null;
    penumpang: { nama: string; nikSamar: string }[];
};

type Props = {
    /** null untuk pendaftaran baru. */
    semula: Semula | null;
    program: { nama: string; tanggalBerangkat: string } | null;
    rute: Rute[];
    maksPenumpang: number;
    batasUsiaBalita: number;
    kunciCaptcha: string | null;
    peringatanTanpaBatal: string;
};

type Isian = {
    nomor_kk: string;
    nama_pendaftar: string;
    nomor_whatsapp: string;
    email: string;
    rute_id: number | null;
    // nikSamar menempel di barisnya, supaya tidak tertukar kalau penumpang lain dihapus.
    penumpang: { nama: string; nik: string; nikSamar?: string }[];
    file_kk: File | null;
    setuju_pdp: '' | '1';
    'cf-turnstile-response': string;
};

type Galat = Record<string, string | undefined>;

/** Isian kirim ulang yang boleh dibiarkan memakai nilai tersimpan. */
type Tetap = { nomor_whatsapp: boolean; email: boolean };

const LANGKAH = ['Data pendaftar', 'Rute', 'Penumpang', 'File KK', 'Periksa dan kirim'];
const TERAKHIR = LANGKAH.length - 1;

/** Langkah tempat sebuah kunci galat (dari browser atau server) ditampilkan. */
function langkahUntuk(kunci: string): number {
    if (['nomor_kk', 'nama_pendaftar', 'nomor_whatsapp', 'email'].includes(kunci)) return 0;
    if (kunci === 'rute_id') return 1;
    if (kunci.startsWith('penumpang')) return 2;
    if (kunci === 'file_kk') return 3;

    return TERAKHIR;
}

/** Hanya membantu pendaftar sebelum pindah langkah; server tetap penentu. */
function periksa(langkah: number, data: Isian, rute: Rute[], pakaiCaptcha: boolean, fileWajib: boolean, tetap: Tetap): Galat {
    const galat: Galat = {};
    const enamBelasDigit = (nilai: string) => /^\d{16}$/.test(nilai);

    if (langkah === 0) {
        if (!enamBelasDigit(data.nomor_kk)) galat.nomor_kk = 'Nomor KK harus 16 digit angka.';
        if (!data.nama_pendaftar.trim()) galat.nama_pendaftar = 'Nama pendaftar wajib diisi.';
        const whatsapp = data.nomor_whatsapp.replace(/\D/g, '').replace(/^0/, '62');
        if (!tetap.nomor_whatsapp && !/^628\d{7,12}$/.test(whatsapp)) galat.nomor_whatsapp = 'Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.';
        const email = data.email.trim();
        if (!tetap.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) galat.email = email ? 'Email tidak valid. Contoh: nama@gmail.com.' : 'Email wajib diisi.';
    }
    if (langkah === 1 && !rute.some((r) => r.id === data.rute_id && bisaDipilih(r))) {
        galat.rute_id = 'Pilih satu rute yang masih punya kursi.';
    }
    if (langkah === 2) {
        data.penumpang.forEach((p, i) => {
            if (!p.nama.trim()) galat[`penumpang.${i}.nama`] = `Nama penumpang ${i + 1} wajib diisi.`;
            if (!enamBelasDigit(p.nik)) galat[`penumpang.${i}.nik`] = `NIK penumpang ${i + 1} harus 16 digit angka.`;
        });
    }
    if (langkah === 3) {
        if (!data.file_kk) {
            if (fileWajib) galat.file_kk = 'Pilih file KK.';
        } else if (data.file_kk.size > BATAS_FILE_KK) galat.file_kk = 'Ukuran file KK maksimal 5 MB.';
        // Sebagian ponsel memberi file tanpa ekstensi, jadi tipe file juga diterima.
        else if (!/\.(jpe?g|png|pdf)$/i.test(data.file_kk.name) && !['image/jpeg', 'image/png', 'application/pdf'].includes(data.file_kk.type)) galat.file_kk = 'File KK harus berformat JPG, PNG, atau PDF.';
    }
    if (langkah === TERAKHIR) {
        if (!data.setuju_pdp) galat.setuju_pdp = 'Anda harus menyetujui pernyataan pemrosesan data pribadi.';
        if (pakaiCaptcha && !data['cf-turnstile-response']) galat['cf-turnstile-response'] = 'Selesaikan captcha dulu, lalu kirim.';
    }

    return galat;
}

/** Galat selain milik satu langkah. Pesan server di langkah lain disimpan sampai langkah itu diperiksa lagi. */
const tanpaLangkah = (galat: Galat, langkah: number): Galat =>
    Object.fromEntries(Object.entries(galat).filter(([kunci]) => langkahUntuk(kunci) !== langkah));

const KELAS_ISIAN = 'border-input bg-card aria-invalid:border-destructive min-h-11 w-full rounded-md border px-3';

function PesanGalat({ id, pesan }: { id: string; pesan?: string }) {
    if (!pesan) return null;

    return (
        <p id={id} className="text-bahaya-foreground font-semibold">
            {pesan}
        </p>
    );
}

const samaran = (nilai?: string, apa = 'nomor') => (nilai ? `Sebelumnya ${nilai}. Ketik ulang ${apa} lengkap.` : undefined);

function Teks({ id, label, galat, petunjuk, ...props }: ComponentProps<'input'> & { id: string; label: string; galat?: string; petunjuk?: string }) {
    const keterangan = [petunjuk && `${id}-petunjuk`, galat && `${id}-galat`].filter(Boolean).join(' ');

    return (
        <div className="space-y-1">
            <label htmlFor={id} className="block font-semibold">
                {label}
            </label>
            <input id={id} className={KELAS_ISIAN} aria-invalid={!!galat} aria-describedby={keterangan || undefined} {...props} />
            {petunjuk && (
                <p id={`${id}-petunjuk`} className="text-muted-foreground text-sm">
                    {petunjuk}
                </p>
            )}
            <PesanGalat id={`${id}-galat`} pesan={galat} />
        </div>
    );
}

/**
 * Isian yang nilai tersimpannya dipakai lagi saat kirim ulang. Yang tampil hanya nilai tersamar,
 * sampai pendaftar memilih menggantinya.
 */
function IsianTersimpan({
    samar,
    diganti,
    onGanti,
    onBatal,
    ...isian
}: ComponentProps<typeof Teks> & { samar?: string | null; diganti: boolean; onGanti: () => void; onBatal: () => void }) {
    if (!samar) return <Teks {...isian} />;

    if (!diganti && !isian.galat) {
        return (
            <div className="flex items-center justify-between gap-3">
                <p className="min-w-0 break-words">
                    <span className="font-semibold">{isian.label}:</span> {samar}
                </p>
                <Button type="button" variant="outline" onClick={onGanti}>
                    Ganti<span className="sr-only"> {isian.label}</span>
                </Button>
            </div>
        );
    }

    return (
        <div className="space-y-2">
            <Teks {...isian} autoFocus={diganti} petunjuk={`Sebelumnya ${samar}.`} />
            <Button type="button" variant="outline" onClick={onBatal}>
                Batal<span className="sr-only"> ganti {isian.label}</span>
            </Button>
        </div>
    );
}

function Ringkasan({ judul, onUbah, children }: { judul: string; onUbah: () => void; children: ReactNode }) {
    return (
        <section className="border-b pb-4">
            <div className="flex items-center justify-between gap-3">
                <h3 className="font-bold">{judul}</h3>
                <button type="button" onClick={onUbah} className="text-primary min-h-11 cursor-pointer underline">
                    Ubah<span className="sr-only"> {judul}</span>
                </button>
            </div>
            <div className="break-words">{children}</div>
        </section>
    );
}

function Formulir({
    semula,
    program,
    rute,
    maksPenumpang,
    batasUsiaBalita,
    kunciCaptcha,
    peringatanTanpaBatal,
}: Props & { program: NonNullable<Props['program']> }) {
    // Tanpa kunci "remember": isian dan file hanya ada di memori halaman.
    const form = useForm<Isian>({
        nomor_kk: '',
        nama_pendaftar: semula?.namaPendaftar ?? '',
        nomor_whatsapp: '',
        email: '',
        rute_id: semula?.ruteId ?? null,
        penumpang: semula?.penumpang.map((p) => ({ ...p, nik: '' })) ?? [{ nama: '', nik: '' }],
        file_kk: null,
        setuju_pdp: '',
        'cf-turnstile-response': '',
    });
    const { data, setData } = form;
    const [diganti, setDiganti] = useState({ nomor_whatsapp: false, email: false });
    const tetap: Tetap = {
        nomor_whatsapp: !!semula?.whatsappSamar && !diganti.nomor_whatsapp,
        email: !!semula?.emailSamar && !diganti.email,
    };
    const [langkah, setLangkah] = useState(0);
    const [galat, setGalat] = useState<Galat>({});
    const [gagalKirim, setGagalKirim] = useState<string | null>(null);
    const [infoKk, setInfoKk] = useState('');
    const [mengompres, setMengompres] = useState(false);
    const [percobaan, setPercobaan] = useState(0);
    const giliran = useRef(0);
    const judul = useRef<HTMLHeadingElement>(null);
    const pindah = useRef(false);

    // Fokus ke judul langkah, supaya pembaca layar dan layar ponsel mulai dari atas.
    useEffect(() => {
        if (pindah.current) judul.current?.focus();
        pindah.current = false;
    });

    function buka(tujuan: number) {
        pindah.current = true;
        setLangkah(tujuan);
    }

    const ganti = (kolom: keyof Tetap) => setDiganti((lama) => ({ ...lama, [kolom]: true }));

    function batalGanti(kolom: keyof Tetap) {
        setDiganti((lama) => ({ ...lama, [kolom]: false }));
        setData(kolom, '');
        setGalat((lama) => ({ ...lama, [kolom]: undefined }));
    }

    function lanjut() {
        const baru = periksa(langkah, data, rute, !!kunciCaptcha, !semula, tetap);
        setGalat({ ...tanpaLangkah(galat, langkah), ...baru });
        if (Object.keys(baru).length === 0) buka(langkah + 1);
    }

    function kirim() {
        // Semua langkah diperiksa lagi: rute bisa penuh atau ditutup setelah pengiriman yang gagal.
        for (let i = 0; i <= TERAKHIR; i++) {
            const baru = periksa(i, data, rute, !!kunciCaptcha, !semula, tetap);
            if (Object.keys(baru).length > 0) {
                setGalat(baru);
                if (i !== langkah) buka(i);

                return;
            }
        }
        setGalat({});
        setGagalKirim(null);

        // Token captcha hanya berlaku sekali: setelah gagal apa pun, widget dibuat ulang.
        const aturUlangCaptcha = () => {
            setData('cf-turnstile-response', '');
            setPercobaan((n) => n + 1);
        };

        // PHP tidak membaca file dari PUT, jadi kirim ulang dikirim sebagai POST dengan _method.
        form.transform((isian) => ({
            ...isian,
            penumpang: isian.penumpang.map(({ nama, nik }) => ({ nama, nik })),
            ...(semula && { _method: 'put' }),
        }));
        form.post(semula ? `/status/${semula.kode}` : '/daftar', {
            preserveScroll: true,
            onError: (server: Galat) => {
                aturUlangCaptcha();
                setGalat(server);
                const bermasalah = Object.keys(server)
                    .filter((kunci) => kunci !== 'formulir')
                    .map(langkahUntuk);
                if (bermasalah.length > 0) buka(Math.min(...bermasalah));
            },
            // Mengembalikan false: halaman galat tidak menggantikan formulir, jadi isian tidak hilang.
            onHttpException: (respons) => {
                aturUlangCaptcha();
                setGagalKirim(
                    respons.status === 429
                        ? 'Terlalu banyak percobaan. Tunggu sebentar (sekitar satu menit), lalu kirim lagi.'
                        : respons.status === 419
                          ? 'Halaman sudah terlalu lama terbuka. Coba kirim sekali lagi.'
                          : 'Pendaftaran gagal dikirim karena gangguan di server. Coba lagi beberapa saat lagi.',
                );

                return false;
            },
            onNetworkError: () => {
                aturUlangCaptcha();
                setGagalKirim('Pendaftaran gagal dikirim. Periksa koneksi internet, lalu coba lagi.');

                return false;
            },
        });
    }

    function diajukan(e: FormEvent) {
        e.preventDefault();
        if (mengompres || form.processing) return;
        if (langkah < TERAKHIR) lanjut();
        else kirim();
    }

    async function pilihFile(file: File | null) {
        const ini = ++giliran.current;
        setGalat((lama) => tanpaLangkah(lama, 3));
        setInfoKk('');
        setMengompres(false);
        setData('file_kk', file);
        if (!file) return;

        let akhir = file;
        if (perluDikompres(file)) {
            // Tombol lanjut ditahan supaya file asli tidak terkirim saat kompresi belum selesai.
            setMengompres(true);
            setInfoKk('Memperkecil foto…');
            akhir = await kompresKk(file);
            if (ini !== giliran.current) return; // pendaftar sudah memilih file lain
            setData('file_kk', akhir);
            setMengompres(false);
        }
        if (akhir.size > BATAS_FILE_KK) {
            setInfoKk(`Ukuran file ${ukuran(akhir.size)}, lebih dari 5 MB. Pilih file yang lebih kecil.`);
        } else {
            setInfoKk(akhir === file ? '' : `Foto diperkecil dari ${ukuran(file.size)} menjadi ${ukuran(akhir.size)}.`);
        }
    }

    function ubahPenumpang(i: number, kolom: 'nama' | 'nik', nilai: string) {
        setData(
            'penumpang',
            data.penumpang.map((p, j) => (j === i ? { ...p, [kolom]: nilai } : p)),
        );
    }

    function hapusPenumpang(i: number) {
        setGalat(tanpaLangkah(galat, 2)); // galat berindeks tidak berlaku lagi
        setData(
            'penumpang',
            data.penumpang.filter((_, j) => j !== i),
        );
    }

    const angka = (nilai: string) => nilai.replace(/\D/g, '').slice(0, 16);
    const ruteTerpilih = rute.find((r) => r.id === data.rute_id);
    const galatUmum = usePage().props.errors?.formulir ?? gagalKirim;
    const galatLangkah = Object.entries(galat).filter(([kunci, pesan]) => pesan && kunci !== 'formulir' && langkahUntuk(kunci) === langkah);

    return (
        <form onSubmit={diajukan} noValidate className="space-y-5">
            <p>
                {program.nama} · berangkat {program.tanggalBerangkat} dari Palangkaraya.
            </p>

            {semula && (
                <Alert variant="bahaya">
                    <CircleX aria-hidden />
                    <p className="break-words">
                        <span className="font-semibold">Alasan penolakan:</span> {semula.alasanPenolakan}
                    </p>
                </Alert>
            )}

            {galatUmum && (
                <Alert variant="bahaya" role="alert">
                    <CircleX aria-hidden />
                    <p className="font-semibold">{galatUmum}</p>
                </Alert>
            )}

            <div>
                <p className="text-muted-foreground text-sm font-semibold">
                    Langkah {langkah + 1} dari {LANGKAH.length}
                </p>
                <ol aria-hidden className="mt-1 flex gap-1">
                    {LANGKAH.map((nama, i) => (
                        <li key={nama} className={`h-2 flex-1 rounded-full ${i === langkah ? 'bg-aksi' : i < langkah ? 'bg-primary' : 'bg-border'}`} />
                    ))}
                </ol>
                <h2 ref={judul} tabIndex={-1} className="mt-3 text-xl font-bold">
                    {LANGKAH[langkah]}
                    <span className="sr-only">
                        , langkah {langkah + 1} dari {LANGKAH.length}
                    </span>
                </h2>
            </div>

            {galatLangkah.length > 0 && (
                <Alert variant="bahaya" role="alert">
                    <CircleX aria-hidden />
                    <div>
                        <p className="font-semibold">Periksa lagi isian berikut:</p>
                        <ul className="list-disc pl-5">
                            {galatLangkah.map(([kunci, pesan]) => (
                                <li key={kunci}>{pesan}</li>
                            ))}
                        </ul>
                    </div>
                </Alert>
            )}

            {/* Isian dikunci selama dikirim, supaya perubahan tidak diam-diam tertinggal. */}
            <fieldset disabled={form.processing} className="min-w-0">
                <Card>
                    <CardContent className="space-y-4">
                        {langkah === 0 && (
                            <>
                                <Teks
                                    id="nomor_kk"
                                    label="Nomor KK"
                                    inputMode="numeric"
                                    autoComplete="off"
                                    value={data.nomor_kk}
                                    onChange={(e) => setData('nomor_kk', angka(e.target.value))}
                                    galat={galat.nomor_kk}
                                    petunjuk={samaran(semula?.nomorKkSamar)}
                                />
                                <Teks
                                    id="nama_pendaftar"
                                    label="Nama pendaftar"
                                    autoComplete="name"
                                    maxLength={100}
                                    value={data.nama_pendaftar}
                                    onChange={(e) => setData('nama_pendaftar', e.target.value)}
                                    galat={galat.nama_pendaftar}
                                />
                                <IsianTersimpan
                                    id="nomor_whatsapp"
                                    label="Nomor WhatsApp"
                                    type="tel"
                                    inputMode="tel"
                                    autoComplete="tel"
                                    placeholder="0812 3456 7890"
                                    value={data.nomor_whatsapp}
                                    onChange={(e) => setData('nomor_whatsapp', e.target.value)}
                                    galat={galat.nomor_whatsapp}
                                    samar={semula?.whatsappSamar}
                                    diganti={diganti.nomor_whatsapp}
                                    onGanti={() => ganti('nomor_whatsapp')}
                                    onBatal={() => batalGanti('nomor_whatsapp')}
                                />
                                <IsianTersimpan
                                    id="email"
                                    label="Email"
                                    type="email"
                                    autoComplete="email"
                                    maxLength={254}
                                    placeholder="nama@gmail.com"
                                    value={data.email}
                                    onChange={(e) => setData('email', e.target.value)}
                                    galat={galat.email}
                                    samar={semula?.emailSamar}
                                    diganti={diganti.email}
                                    onGanti={() => ganti('email')}
                                    onBatal={() => batalGanti('email')}
                                />
                            </>
                        )}

                        {langkah === 1 && (
                            <fieldset className="space-y-2" aria-describedby={galat.rute_id ? 'rute-galat' : undefined}>
                                <legend className="sr-only">Pilih rute</legend>
                                {rute.map((r) => (
                                    <label
                                        key={r.id}
                                        className={`flex min-h-11 items-center gap-3 rounded-lg border p-3 ${!bisaDipilih(r) ? 'bg-muted text-muted-foreground' : 'has-checked:border-primary has-checked:bg-accent cursor-pointer'}`}
                                    >
                                        <input
                                            type="radio"
                                            name="rute_id"
                                            className="accent-primary size-5 shrink-0"
                                            disabled={!bisaDipilih(r)}
                                            checked={bisaDipilih(r) && data.rute_id === r.id}
                                            onChange={() => setData('rute_id', r.id)}
                                        />
                                        <span>
                                            <span className="block font-semibold">Palangkaraya → {r.nama}</span>
                                            <span className="block text-sm">
                                                {r.teksKuota}
                                                {!bisaDipilih(r) && ' · tidak bisa dipilih'}
                                            </span>
                                        </span>
                                    </label>
                                ))}
                                <PesanGalat id="rute-galat" pesan={galat.rute_id} />
                            </fieldset>
                        )}

                        {langkah === 2 && (
                            <>
                                <p className="text-muted-foreground text-sm">
                                    Isi nama dan NIK sesuai KK, 1 sampai {maksPenumpang} orang. Balita (di bawah {batasUsiaBalita} tahun pada tanggal
                                    keberangkatan) tidak memakai kursi, tetapi tetap dihitung dalam batas {maksPenumpang} penumpang.
                                </p>
                                <PesanGalat id="penumpang-galat" pesan={galat.penumpang} />
                                {data.penumpang.map((p, i) => (
                                    <fieldset key={i} className="space-y-3 border-t pt-3">
                                        <legend className="sr-only">Penumpang {i + 1}</legend>
                                        <div className="flex min-h-11 items-center justify-between">
                                            <p aria-hidden className="font-bold">
                                                Penumpang {i + 1}
                                            </p>
                                            {data.penumpang.length > 1 && (
                                                <Button type="button" variant="outline" onClick={() => hapusPenumpang(i)}>
                                                    <Trash2 aria-hidden />
                                                    Hapus<span className="sr-only"> penumpang {i + 1}</span>
                                                </Button>
                                            )}
                                        </div>
                                        <Teks
                                            id={`nama-${i}`}
                                            label="Nama"
                                            maxLength={100}
                                            autoComplete="off"
                                            value={p.nama}
                                            onChange={(e) => ubahPenumpang(i, 'nama', e.target.value)}
                                            galat={galat[`penumpang.${i}.nama`]}
                                        />
                                        <Teks
                                            id={`nik-${i}`}
                                            label="NIK"
                                            inputMode="numeric"
                                            autoComplete="off"
                                            value={p.nik}
                                            onChange={(e) => ubahPenumpang(i, 'nik', angka(e.target.value))}
                                            galat={galat[`penumpang.${i}.nik`]}
                                            petunjuk={samaran(p.nikSamar, 'NIK')}
                                        />
                                    </fieldset>
                                ))}
                                {data.penumpang.length < maksPenumpang && (
                                    <Button type="button" variant="outline" onClick={() => setData('penumpang', [...data.penumpang, { nama: '', nik: '' }])}>
                                        <Plus aria-hidden />
                                        Tambah penumpang
                                    </Button>
                                )}
                            </>
                        )}

                        {/* Selalu terpasang supaya pilihan file tetap terlihat saat kembali ke langkah ini. */}
                        <div hidden={langkah !== 3} className="space-y-2">
                            <label htmlFor="file_kk" className="block font-semibold">
                                Foto atau scan KK (JPG, PNG, atau PDF, maksimal 5 MB)
                            </label>
                            {semula && <p className="text-muted-foreground text-sm">Kosongkan kalau file KK yang sudah dikirim tidak perlu diganti.</p>}
                            <input
                                id="file_kk"
                                type="file"
                                accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                                aria-invalid={!!galat.file_kk}
                                aria-describedby={galat.file_kk ? 'file-galat' : undefined}
                                onChange={(e) => pilihFile(e.target.files?.[0] ?? null)}
                                className="file:bg-secondary file:text-secondary-foreground w-full file:mr-3 file:min-h-11 file:rounded-md file:border-0 file:px-4 file:font-semibold"
                            />
                            <p role="status" className="font-semibold">
                                {infoKk}
                            </p>
                            <PesanGalat id="file-galat" pesan={galat.file_kk} />
                        </div>

                        {langkah === TERAKHIR && (
                            <>
                                <Ringkasan judul="Data pendaftar" onUbah={() => buka(0)}>
                                    <p>Nomor KK: {data.nomor_kk}</p>
                                    <p>Nama: {data.nama_pendaftar}</p>
                                    <p>WhatsApp: {tetap.nomor_whatsapp ? `${semula?.whatsappSamar} (tetap)` : data.nomor_whatsapp}</p>
                                    <p>Email: {tetap.email ? `${semula?.emailSamar} (tetap)` : data.email}</p>
                                </Ringkasan>
                                <Ringkasan judul="Rute" onUbah={() => buka(1)}>
                                    <p>Palangkaraya → {ruteTerpilih?.nama}</p>
                                </Ringkasan>
                                <Ringkasan judul="Penumpang" onUbah={() => buka(2)}>
                                    <ol className="list-decimal pl-5">
                                        {data.penumpang.map((p, i) => (
                                            <li key={i}>
                                                {p.nama} · NIK {p.nik}
                                            </li>
                                        ))}
                                    </ol>
                                </Ringkasan>
                                <Ringkasan judul="File KK" onUbah={() => buka(3)}>
                                    <p>{data.file_kk ? `${data.file_kk.name} (${ukuran(data.file_kk.size)})` : 'Tidak diganti. File yang sudah dikirim tetap dipakai.'}</p>
                                </Ringkasan>

                                <div className="space-y-2">
                                    <h3 className="font-bold">Persetujuan pemrosesan data pribadi</h3>
                                    <p className="text-sm">
                                        Data yang Anda isi (nomor KK, nama, NIK, nomor WhatsApp, email, dan file KK) dipakai Dinas Perhubungan hanya untuk
                                        memverifikasi pendaftaran, mengirim pemberitahuan, membagi penumpang ke bis, dan mencatat kehadiran program ini, sesuai Undang-Undang
                                        Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi. File KK hanya bisa dilihat petugas verifikasi dan admin.
                                        Data pribadi dihapus atau dianonimkan 90 hari setelah tanggal keberangkatan.
                                    </p>
                                    <p className="text-sm">
                                        Pemberitahuan dikirim lewat layanan email pihak ketiga di luar Dinas Perhubungan, yang bisa berada di luar
                                        Indonesia. Layanan itu menerima alamat email dan isi pemberitahuan, tanpa nomor KK, NIK, atau file KK.
                                    </p>
                                    {kunciCaptcha && (
                                        <p className="text-sm">
                                            Untuk mencegah pengiriman otomatis, formulir ini memakai Cloudflare Turnstile. Cloudflare, penyedia di luar
                                            Dinas Perhubungan, menerima alamat IP dan informasi teknis browser Anda. Isian formulir dan file KK tidak
                                            dikirim ke Cloudflare.
                                        </p>
                                    )}
                                    <label className="flex min-h-11 cursor-pointer items-start gap-3">
                                        <input
                                            type="checkbox"
                                            className="accent-primary mt-0.5 size-5 shrink-0"
                                            checked={data.setuju_pdp === '1'}
                                            aria-describedby={galat.setuju_pdp ? 'pdp-galat' : undefined}
                                            onChange={(e) => setData('setuju_pdp', e.target.checked ? '1' : '')}
                                        />
                                        <span className="font-semibold">Saya sudah membaca dan menyetujui pemrosesan data pribadi di atas.</span>
                                    </label>
                                    <PesanGalat id="pdp-galat" pesan={galat.setuju_pdp} />
                                </div>

                                {kunciCaptcha && (
                                    <div className="space-y-2">
                                        <WidgetTurnstile
                                            key={percobaan}
                                            kunci={kunciCaptcha}
                                            onToken={(token) => setData('cf-turnstile-response', token)}
                                        />
                                        <PesanGalat id="captcha-galat" pesan={galat['cf-turnstile-response']} />
                                    </div>
                                )}

                                <Alert variant="peringatan">
                                    <TriangleAlert aria-hidden />
                                    <p className="font-semibold">{peringatanTanpaBatal}</p>
                                </Alert>
                            </>
                        )}
                    </CardContent>
                </Card>
            </fieldset>

            <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">
                {langkah > 0 ? (
                    <Button
                        type="button"
                        variant="outline"
                        disabled={form.processing || mengompres}
                        onClick={() => buka(langkah - 1)}
                    >
                        Kembali
                    </Button>
                ) : (
                    <span />
                )}
                <Button type="submit" variant="aksi" disabled={form.processing || mengompres}>
                    {langkah < TERAKHIR ? 'Lanjut' : form.processing ? 'Mengirim…' : semula ? 'Kirim ulang' : 'Kirim pendaftaran'}
                </Button>
            </div>
        </form>
    );
}

export default function FormulirPendaftaran(props: Props) {
    const { errors } = usePage().props;
    const { semula } = props;

    return (
        <LayoutPublik>
            <Head title={semula ? 'Perbaiki pendaftaran' : 'Daftar mudik gratis'} />

            <div className="space-y-5">
                <a href={semula ? `/status/${semula.kode}` : '/'} className="text-primary inline-flex min-h-11 items-center underline">
                    {semula ? '← Status pendaftaran' : '← Beranda'}
                </a>
                <h1 className="text-2xl font-bold">{semula ? `Perbaiki pendaftaran ${semula.kode}` : 'Formulir pendaftaran'}</h1>
                <p>
                    {semula ? 'Belum yakin apa yang perlu diperbaiki? ' : 'Belum siap? '}
                    <a href={semula ? '/panduan#ditolak' : '/panduan'} className="text-primary font-semibold underline">
                        Baca panduan pendaftaran
                    </a>
                </p>

                {props.program ? (
                    <Formulir {...props} program={props.program} />
                ) : (
                    <Alert variant="bahaya" role={errors?.formulir ? 'alert' : undefined}>
                        <CircleX aria-hidden />
                        <p className="font-semibold">
                            Pendaftaran sedang tidak dibuka. Lihat jadwalnya di{' '}
                            <a href="/" className="underline">
                                beranda
                            </a>
                            .
                        </p>
                    </Alert>
                )}
            </div>
        </LayoutPublik>
    );
}
