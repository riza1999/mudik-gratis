import { Head, Link, router, usePage } from '@inertiajs/react';
import { Check, CheckCheck, CircleX, Download, Search, X } from 'lucide-react';
import { useRef, useState, type FormEvent } from 'react';

import { ISIAN } from '@/components/isian';
import { PemindaiQr } from '@/components/pemindai-qr';
import { RingkasanKehadiran, type Ringkasan } from '@/components/ringkasan-kehadiran';
import { Alert } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import LayoutPetugas from '@/layouts/layout-petugas';
import { cn } from '@/lib/utils';

type Kehadiran = 'hadir' | 'tidak_hadir';
type Penumpang = { id: number; nama: string; usia: number; balita: boolean; nik: string; kehadiran: Kehadiran | null };
type Props = {
    bis: { id: number; nomor: string; rute: string };
    cari: string;
    ringkasan: Ringkasan;
    manifest: string;
    daftar: { kode: string; nama: string; penumpang: Penumpang[] }[];
};

const PILIHAN = [
    { nilai: 'hadir', label: 'Hadir', Ikon: Check, terpilih: 'border-berhasil-foreground bg-berhasil-foreground hover:bg-berhasil-foreground text-white hover:text-white' },
    { nilai: 'tidak_hadir', label: 'Tidak hadir', Ikon: X, terpilih: 'border-bahaya-foreground bg-bahaya-foreground hover:bg-bahaya-foreground text-white hover:text-white' },
] as const;

const ISIAN_BIS = `${ISIAN} min-h-12 flex-1`;

export default function CheckinBis({ bis, cari, ringkasan, manifest, daftar }: Props) {
    const { errors } = usePage().props;
    const [sibuk, setSibuk] = useState(false);
    // Ref, karena kamera memanggil `buka` dari render saat ia dinyalakan.
    const berjalan = useRef(false);
    const [putus, setPutus] = useState(false);
    const [kode, setKode] = useState('');
    const [kataCari, setKataCari] = useState(cari);
    const url = `/checkin/bis/${bis.id}`;

    // Satu pengiriman pada satu waktu: kunjungan Inertia baru membatalkan yang sedang berjalan.
    const opsi = {
        onStart: () => {
            berjalan.current = true;
            setSibuk(true);
            setPutus(false);
        },
        onFinish: () => {
            berjalan.current = false;
            setSibuk(false);
        },
        onNetworkError: () => setPutus(true),
    };
    // Posisi gulir dan isian dipertahankan saat menandai.
    const opsiTandai = { ...opsi, preserveScroll: true, preserveState: true };

    function buka(nilai: string) {
        if (!berjalan.current) router.get(`${url}/pindai`, { kode: nilai }, opsi);
    }

    function kirimKode(e: FormEvent) {
        e.preventDefault();
        buka(kode);
    }

    function kirimCari(e: FormEvent) {
        e.preventDefault();
        router.get(url, kataCari.trim() ? { cari: kataCari } : {}, opsi);
    }

    return (
        <LayoutPetugas beranda="/checkin">
            <Head title={`Check-in bis ${bis.nomor}`} />

            <div className="space-y-5">
                <Link href="/checkin" className="text-primary inline-flex min-h-11 items-center underline">
                    ← Pilih bis
                </Link>
                <h1 className="text-2xl font-bold">
                    Bis {bis.nomor} · {bis.rute}
                </h1>
                <RingkasanKehadiran ringkasan={ringkasan} />
                {/* Tautan biasa: unduhan, bukan navigasi Inertia. */}
                <a href={manifest} className="text-primary inline-flex min-h-11 items-center gap-2 underline">
                    <Download aria-hidden className="size-5" />
                    Unduh manifest (PDF)
                </a>

                <PemindaiQr onHasil={buka} />
                <form onSubmit={kirimKode} className="flex gap-2">
                    <Input
                        value={kode}
                        onChange={(e) => setKode(e.target.value)}
                        placeholder="Kode pendaftaran"
                        aria-label="Kode pendaftaran"
                        autoComplete="off"
                        autoCapitalize="characters"
                        spellCheck={false}
                        className={ISIAN_BIS}
                    />
                    <Button type="submit" disabled={sibuk} className="min-h-12">
                        Buka
                    </Button>
                </form>
                {(errors.kode || errors.kehadiran) && (
                    <Alert variant="bahaya" role="alert">
                        <CircleX aria-hidden />
                        <p className="text-lg font-semibold">{errors.kode || errors.kehadiran}</p>
                    </Alert>
                )}

                <form onSubmit={kirimCari} role="search" className="flex flex-wrap gap-2">
                    <Input
                        value={kataCari}
                        onChange={(e) => setKataCari(e.target.value)}
                        placeholder="Nama atau kode pendaftaran"
                        aria-label="Cari di bis ini"
                        className={ISIAN_BIS}
                    />
                    <Button type="submit" variant="outline" disabled={sibuk} className="min-h-12">
                        <Search aria-hidden />
                        Cari
                    </Button>
                    {cari !== '' && (
                        <Link href={url} className="text-primary inline-flex min-h-11 w-full items-center underline">
                            Tampilkan semua
                        </Link>
                    )}
                </form>

                {putus && (
                    <Alert variant="bahaya" role="alert" className="fixed inset-x-4 bottom-4 z-10 mx-auto max-w-3xl shadow-lg">
                        <CircleX aria-hidden />
                        <p className="font-semibold">Tidak tersambung. Periksa jaringan, lalu coba lagi.</p>
                    </Alert>
                )}

                {daftar.length === 0 && <p>{cari === '' ? 'Tidak ada penumpang di bis ini.' : `Tidak ada yang cocok dengan “${cari}” di bis ini.`}</p>}

                {daftar.map((pendaftaran) => (
                    <Card key={pendaftaran.kode}>
                        <CardContent className="space-y-4">
                            <h2 className="text-lg font-bold">
                                {pendaftaran.nama} <span className="text-muted-foreground font-mono text-sm font-normal">{pendaftaran.kode}</span>
                            </h2>
                            <ol className="divide-y">
                                {pendaftaran.penumpang.map((penumpang) => (
                                    <li key={penumpang.id} className="space-y-2 py-3">
                                        <p>
                                            <span className="block font-semibold">{penumpang.nama}</span>
                                            <span className="text-muted-foreground block text-sm">
                                                {penumpang.usia} tahun · NIK {penumpang.nik}
                                                {penumpang.balita && ' · balita'}
                                            </span>
                                        </p>
                                        <div role="group" aria-label={`Kehadiran ${penumpang.nama}`} className="grid grid-cols-2 gap-2">
                                            {PILIHAN.map(({ nilai, label, Ikon, terpilih }) => (
                                                <Button
                                                    key={nilai}
                                                    type="button"
                                                    variant="outline"
                                                    aria-pressed={penumpang.kehadiran === nilai}
                                                    disabled={sibuk}
                                                    onClick={() => router.put(`/checkin/penumpang/${penumpang.id}`, { kehadiran: nilai, cari }, opsiTandai)}
                                                    className={cn(
                                                        'border-input bg-card h-auto min-h-14 cursor-pointer border-2 text-base font-semibold disabled:opacity-60',
                                                        penumpang.kehadiran === nilai && terpilih,
                                                    )}
                                                >
                                                    {/* Ikon hanya pada yang terpilih, supaya status tidak hanya dibedakan warna. */}
                                                    {penumpang.kehadiran === nilai && <Ikon aria-hidden className="size-5" />}
                                                    {label}
                                                </Button>
                                            ))}
                                        </div>
                                    </li>
                                ))}
                            </ol>
                            <Button
                                type="button"
                                disabled={sibuk}
                                onClick={() => router.post(`${url}/pendaftaran/${pendaftaran.kode}/hadir-semua`, { cari }, opsiTandai)}
                                className="min-h-14 w-full text-lg"
                            >
                                <CheckCheck aria-hidden />
                                Hadir semua
                            </Button>
                        </CardContent>
                    </Card>
                ))}
            </div>
        </LayoutPetugas>
    );
}
