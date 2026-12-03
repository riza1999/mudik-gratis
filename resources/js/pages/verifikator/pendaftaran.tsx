import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { Check, CircleX, X } from 'lucide-react';
import type { FormEvent } from 'react';

import { Alert } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import LayoutPetugas from '@/layouts/layout-petugas';

type Penumpang = { id: number; nama: string; nik: string; usia: number; balita: boolean; usiaNik: number | null };
type Props = {
    pendaftaran: {
        kode: string;
        nama: string;
        status: string;
        menunggu: boolean;
        usiaBisaDikoreksi: boolean;
        rute: string;
        sisaKuota: number;
        nomorKk: string;
        whatsapp: string;
        alasanPenolakan: string | null;
        versi: string;
    };
    penumpang: Penumpang[];
    pilihanAlasan: { nilai: string; label: string }[];
    fileKk: string;
};

const ISIAN = 'border-input bg-card min-h-11 rounded-md border px-3 text-lg';

function Galat({ id, pesan }: { id: string; pesan?: string }) {
    return (
        pesan && (
            <p id={id} role="alert" className="text-bahaya-foreground font-semibold">
                {pesan}
            </p>
        )
    );
}

function KoreksiUsia({ kode, penumpang }: { kode: string; penumpang: Penumpang }) {
    // Formulir sendiri per penumpang, supaya galat muncul di isian yang dikirim.
    const { data, setData, post, processing, errors, recentlySuccessful } = useForm({ usia: String(penumpang.usia) });
    const id = `usia-${penumpang.id}`;

    function kirim(e: FormEvent) {
        e.preventDefault();
        post(`/verifikator/pendaftaran/${kode}/penumpang/${penumpang.id}/usia`, { preserveScroll: true });
    }

    return (
        <form onSubmit={kirim} noValidate className="space-y-1">
            <div className="flex flex-wrap items-center gap-2">
                <label htmlFor={id} className="text-sm">
                    Usia <span className="sr-only">{penumpang.nama}</span>
                </label>
                <input
                    id={id}
                    type="number"
                    inputMode="numeric"
                    min={0}
                    max={120}
                    value={data.usia}
                    onChange={(e) => setData('usia', e.target.value)}
                    aria-invalid={!!errors.usia}
                    aria-describedby={errors.usia ? `galat-${id}` : undefined}
                    className={`${ISIAN} w-24`}
                />
                <Button type="submit" variant="outline" disabled={processing}>
                    {processing ? 'Menyimpan…' : 'Koreksi usia'}
                </Button>
                {/* Pesan halaman ada di atas; ini yang terlihat di dekat isiannya. */}
                <span role="status" className="text-berhasil-foreground font-semibold">
                    {recentlySuccessful && 'Tersimpan'}
                </span>
            </div>
            <Galat id={`galat-${id}`} pesan={errors.usia} />
        </form>
    );
}

function Keputusan({ pendaftaran, pilihanAlasan }: Pick<Props, 'pendaftaran' | 'pilihanAlasan'>) {
    const url = `/verifikator/pendaftaran/${pendaftaran.kode}`;
    const terima = useForm({});
    const tolak = useForm({ alasan: '', catatan: '' });
    const sibuk = terima.processing || tolak.processing;
    // Versi data yang sedang dilihat: keputusan ditolak kalau pendaftaran sudah dikirim ulang.
    const versi = pendaftaran.versi;

    function kirimTerima(e: FormEvent) {
        e.preventDefault();
        terima.transform(() => ({ versi }));
        // Tanpa preserveScroll: galatnya tampil di atas halaman.
        terima.post(`${url}/terima`);
    }

    function kirimTolak(e: FormEvent) {
        e.preventDefault();
        tolak.transform((data) => ({ ...data, versi }));
        // Galat isian: tetap di tempat. Galat pendaftaran tampil di atas halaman.
        tolak.post(`${url}/tolak`, { preserveScroll: (page) => !page.props.errors.pendaftaran });
    }

    return (
        <>
            <Card>
                <CardContent className="space-y-3">
                    <h2 className="text-lg font-bold">Terima</h2>
                    <form onSubmit={kirimTerima}>
                        <Button type="submit" variant="aksi" disabled={sibuk} className="w-full">
                            <Check aria-hidden />
                            {terima.processing ? 'Menyimpan…' : 'Terima pendaftaran'}
                        </Button>
                    </form>
                </CardContent>
            </Card>

            <Card className="border-bahaya-foreground/40">
                <CardContent>
                    <h2 className="mb-3 text-lg font-bold">Tolak</h2>
                    <form onSubmit={kirimTolak} noValidate className="space-y-3">
                        <div className="space-y-1">
                            <label htmlFor="alasan" className="block font-semibold">
                                Alasan penolakan
                            </label>
                            <select
                                id="alasan"
                                value={tolak.data.alasan}
                                onChange={(e) => tolak.setData('alasan', e.target.value)}
                                aria-invalid={!!tolak.errors.alasan}
                                aria-describedby={tolak.errors.alasan ? 'galat-alasan' : undefined}
                                className={`${ISIAN} w-full`}
                            >
                                <option value="">Pilih alasan</option>
                                {pilihanAlasan.map((alasan) => (
                                    <option key={alasan.nilai} value={alasan.nilai}>
                                        {alasan.label}
                                    </option>
                                ))}
                            </select>
                            <Galat id="galat-alasan" pesan={tolak.errors.alasan} />
                        </div>
                        <div className="space-y-1">
                            <label htmlFor="catatan" className="block font-semibold">
                                Keterangan untuk pendaftar <span className="font-normal">(wajib kalau memilih Lainnya)</span>
                            </label>
                            <textarea
                                id="catatan"
                                rows={3}
                                maxLength={500}
                                value={tolak.data.catatan}
                                onChange={(e) => tolak.setData('catatan', e.target.value)}
                                aria-invalid={!!tolak.errors.catatan}
                                aria-describedby={tolak.errors.catatan ? 'galat-catatan' : undefined}
                                className={`${ISIAN} w-full py-2`}
                            />
                            <Galat id="galat-catatan" pesan={tolak.errors.catatan} />
                        </div>
                        <Button type="submit" disabled={sibuk} className="bg-bahaya-foreground hover:bg-bahaya-foreground/90 w-full text-white">
                            <X aria-hidden />
                            {tolak.processing ? 'Menyimpan…' : 'Tolak pendaftaran'}
                        </Button>
                    </form>
                </CardContent>
            </Card>
        </>
    );
}

export default function Pendaftaran({ pendaftaran, penumpang, pilihanAlasan, fileKk }: Props) {
    const { errors } = usePage().props;
    // Kalau isian usianya sudah hilang (diputuskan verifikator lain), galatnya pindah ke atas.
    const galat = errors.pendaftaran || (!pendaftaran.usiaBisaDikoreksi && errors.usia);

    return (
        <LayoutPetugas beranda="/verifikator" lebar>
            <Head title={`Pendaftaran ${pendaftaran.kode}`} />

            <div className="space-y-4">
                <Link href="/verifikator" className="text-primary inline-flex min-h-11 items-center underline">
                    ← Antrean
                </Link>
                <h1 className="text-2xl font-bold">
                    {pendaftaran.nama} <span className="text-muted-foreground font-mono text-base font-normal">{pendaftaran.kode}</span>
                </h1>
                {/* Di luar bagian keputusan: tetap tampil kalau statusnya sudah diputuskan orang lain. */}
                {galat && (
                    <Alert variant="bahaya" role="alert">
                        <CircleX aria-hidden />
                        <p className="font-semibold">{galat}</p>
                    </Alert>
                )}

                {/* Ponsel: data, file KK, lalu keputusan. Layar lebar: file KK di kanan. */}
                <div className="grid items-start gap-4 min-[900px]:grid-cols-[minmax(20rem,2fr)_3fr] min-[900px]:grid-rows-[auto_1fr]">
                    <div className="space-y-4">
                        <Card>
                            <CardContent>
                                <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2">
                                    <dt className="text-muted-foreground">Status</dt>
                                    <dd className="font-semibold">{pendaftaran.status}</dd>
                                    <dt className="text-muted-foreground">Rute</dt>
                                    <dd className="font-semibold">
                                        Palangkaraya → {pendaftaran.rute} (sisa kuota {pendaftaran.sisaKuota} kursi)
                                    </dd>
                                    <dt className="text-muted-foreground">Nomor KK</dt>
                                    <dd className="font-mono break-all">{pendaftaran.nomorKk}</dd>
                                    <dt className="text-muted-foreground">WhatsApp</dt>
                                    <dd className="font-mono break-all">{pendaftaran.whatsapp}</dd>
                                    {pendaftaran.alasanPenolakan && (
                                        <>
                                            <dt className="text-muted-foreground">Alasan penolakan</dt>
                                            <dd>{pendaftaran.alasanPenolakan}</dd>
                                        </>
                                    )}
                                </dl>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardContent>
                                <h2 className="text-lg font-bold">Penumpang</h2>
                                <ol className="divide-y">
                                    {penumpang.map((p) => (
                                        <li key={p.id} className="space-y-2 py-3">
                                            <p>
                                                <span className="block font-semibold">{p.nama}</span>
                                                <span className="block text-sm">
                                                    NIK <span className="font-mono">{p.nik}</span> · {p.usia} tahun
                                                    {p.balita && ' · balita'}
                                                </span>
                                                {p.usiaNik !== null && (
                                                    <span className="text-muted-foreground block text-sm">dikoreksi, hasil hitung NIK {p.usiaNik} tahun</span>
                                                )}
                                            </p>
                                            {pendaftaran.usiaBisaDikoreksi && <KoreksiUsia kode={pendaftaran.kode} penumpang={p} />}
                                        </li>
                                    ))}
                                </ol>
                            </CardContent>
                        </Card>
                    </div>

                    <section aria-labelledby="judul-kk" className="space-y-2 min-[900px]:sticky min-[900px]:top-20 min-[900px]:col-start-2 min-[900px]:row-span-2 min-[900px]:row-start-1">
                        <h2 id="judul-kk" className="text-lg font-bold">
                            File KK
                        </h2>
                        {/* key: dimuat ulang kalau pendaftaran dikirim ulang. Setiap pemuatan tercatat di log audit. */}
                        <iframe
                            key={`${fileKk}-${pendaftaran.versi}`}
                            src={fileKk}
                            title={`File KK ${pendaftaran.kode}`}
                            className="bg-card h-[70vh] w-full rounded-lg border"
                        />
                        <a href={fileKk} target="_blank" rel="noopener" className="text-primary inline-flex min-h-11 items-center underline">
                            Buka di tab baru
                        </a>
                    </section>

                    {pendaftaran.menunggu && (
                        <div className="space-y-4">
                            <Keputusan key={pendaftaran.kode} pendaftaran={pendaftaran} pilihanAlasan={pilihanAlasan} />
                        </div>
                    )}
                </div>
            </div>
        </LayoutPetugas>
    );
}
