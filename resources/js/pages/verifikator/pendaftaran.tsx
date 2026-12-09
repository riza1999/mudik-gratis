import { Head, Link, usePage } from '@inertiajs/react';
import { CircleX } from 'lucide-react';

import { Keputusan, KoreksiUsia } from '@/components/keputusan';
import { TombolWhatsapp } from '@/components/tombol-whatsapp';
import { Alert } from '@/components/ui/alert';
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
        ruteId: number;
        sisaKuota: number;
        nomorKk: string;
        whatsapp: string;
        alasanPenolakan: string | null;
        versi: string;
    };
    penumpang: Penumpang[];
    pilihanAlasan: { nilai: string; label: string }[];
    fileKk: string;
    tautanWhatsapp: string | null;
};

export default function Pendaftaran({ pendaftaran, penumpang, pilihanAlasan, fileKk, tautanWhatsapp }: Props) {
    const { errors } = usePage().props;
    const url = `/verifikator/pendaftaran/${pendaftaran.kode}`;
    // Kalau isian usianya sudah hilang (diputuskan verifikator lain), galatnya pindah ke atas.
    const galat = errors.pendaftaran || (!pendaftaran.usiaBisaDikoreksi && errors.usia);

    return (
        <LayoutPetugas beranda="/verifikator" lebar>
            <Head title={`Pendaftaran ${pendaftaran.kode}`} />

            <div className="space-y-4">
                <Link href={`/verifikator/rute/${pendaftaran.ruteId}`} className="text-primary inline-flex min-h-11 items-center underline">
                    ← Antrean {pendaftaran.rute}
                </Link>
                <h1 className="text-2xl font-bold">
                    {pendaftaran.nama} <span className="text-muted-foreground font-mono text-base font-normal">{pendaftaran.kode}</span>
                </h1>
                {tautanWhatsapp && <TombolWhatsapp href={tautanWhatsapp} />}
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
                                            {pendaftaran.usiaBisaDikoreksi && <KoreksiUsia url={url} penumpang={p} />}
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
                            <Keputusan key={url} url={url} versi={pendaftaran.versi} pilihanAlasan={pilihanAlasan} />
                        </div>
                    )}
                </div>
            </div>
        </LayoutPetugas>
    );
}
