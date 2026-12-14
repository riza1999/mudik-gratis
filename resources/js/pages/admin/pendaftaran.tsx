import { Head, Link, usePage } from '@inertiajs/react';
import { CircleX, FileText } from 'lucide-react';

import { CabutPenerimaan, Keputusan, KoreksiUsia } from '@/components/keputusan';
import { PratinjauKk } from '@/components/pratinjau-kk';
import { TombolWhatsapp } from '@/components/tombol-whatsapp';
import { Alert } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import LayoutAdmin from '@/layouts/layout-admin';

type Props = {
    pendaftaran: {
        kode: string;
        nama: string;
        status: string;
        menunggu: boolean;
        bisaDicabut: boolean;
        usiaBisaDikoreksi: boolean;
        sisaKuota: number | null;
        versi: string;
        alasanPenolakan: string | null;
        rute: string;
        nomorKk: string | null;
        whatsapp: string | null;
        diajukan: string;
    };
    penumpang: { id: number; nama: string; nik: string | null; usia: number; balita: boolean; usiaNik: number | null }[];
    pilihanAlasan: { nilai: string; label: string }[];
    pilihanAlasanCabut: { nilai: string; label: string }[];
    ruteId: number;
    arsip: { id: number; nama: string } | null;
    tautanWhatsapp: string | null;
    fileKk: string | null;
};

const KEMBALI = 'text-primary inline-flex min-h-11 items-center underline';
const DIHAPUS = '(dihapus)';

export default function Pendaftaran({ pendaftaran, penumpang, pilihanAlasan, pilihanAlasanCabut, ruteId, arsip, tautanWhatsapp, fileKk }: Props) {
    const { errors } = usePage().props;
    const url = `/admin/pendaftaran/${pendaftaran.kode}`;
    // Kalau isian usianya sudah hilang (diputuskan orang lain), galatnya pindah ke atas.
    const galat = errors.pendaftaran || (!pendaftaran.usiaBisaDikoreksi && errors.usia);
    // Dengan pratinjau, kartu lain tetap di kolom kiri.
    const kiri = fileKk ? 'xl:col-start-1' : undefined;

    return (
        <LayoutAdmin bagian={arsip ? '/admin/program' : undefined}>
            <Head title={`Pendaftaran ${pendaftaran.kode}`} />

            <div className="space-y-4">
                {arsip ? (
                    <Link href={`/admin/program/${arsip.id}`} className={KEMBALI}>
                        ← Arsip {arsip.nama}
                    </Link>
                ) : (
                    <Link href={`/admin/pendaftaran?rute=${ruteId}`} className={KEMBALI}>
                        ← Pendaftaran {pendaftaran.rute}
                    </Link>
                )}
                <h1 className="text-2xl font-bold">
                    {pendaftaran.nama} <span className="text-muted-foreground font-mono text-base font-normal">{pendaftaran.kode}</span>
                </h1>
                {galat && (
                    <Alert variant="bahaya" role="alert">
                        <CircleX aria-hidden />
                        <p className="font-semibold">{galat}</p>
                    </Alert>
                )}

                <div className="flex flex-wrap gap-3">
                    {tautanWhatsapp && <TombolWhatsapp href={tautanWhatsapp} />}
                    {fileKk ? (
                        <Button asChild variant="outline">
                            <a href={fileKk} target="_blank" rel="noopener">
                                <FileText aria-hidden />
                                Buka file KK
                            </a>
                        </Button>
                    ) : (
                        <p className="self-center">File KK sudah dihapus.</p>
                    )}
                </div>

                {/* Layar lebar: file KK di kanan. Layar sempit: data, file KK, lalu keputusan. */}
                <div className={`grid items-start gap-4 ${fileKk ? 'xl:grid-cols-2 xl:grid-rows-[auto_auto_1fr]' : 'lg:grid-cols-2'}`}>
                    <Card className={kiri}>
                        <CardContent>
                            <dl className="grid gap-x-4 sm:grid-cols-[auto_1fr] sm:gap-y-2 max-sm:[&_dd]:mb-2">
                                <dt className="text-muted-foreground">Status</dt>
                                <dd className="font-semibold">{pendaftaran.status}</dd>
                                {pendaftaran.alasanPenolakan && (
                                    <>
                                        <dt className="text-muted-foreground">Alasan penolakan</dt>
                                        <dd>{pendaftaran.alasanPenolakan}</dd>
                                    </>
                                )}
                                <dt className="text-muted-foreground">Rute</dt>
                                <dd className="font-semibold">
                                    Palangkaraya → {pendaftaran.rute}
                                    {pendaftaran.sisaKuota !== null && ` (sisa kuota ${pendaftaran.sisaKuota} kursi)`}
                                </dd>
                                <dt className="text-muted-foreground">Nomor KK</dt>
                                <dd className="font-mono break-all">{pendaftaran.nomorKk ?? DIHAPUS}</dd>
                                <dt className="text-muted-foreground">Nomor WhatsApp</dt>
                                <dd className="font-mono break-all">{pendaftaran.whatsapp ?? DIHAPUS}</dd>
                                <dt className="text-muted-foreground">Diajukan</dt>
                                <dd>{pendaftaran.diajukan} WIB</dd>
                            </dl>
                        </CardContent>
                    </Card>

                    <Card className={kiri}>
                        <CardContent>
                            <h2 className="text-lg font-bold">Penumpang</h2>
                            <ol className="divide-y">
                                {penumpang.map((p) => (
                                    <li key={p.id} className="space-y-2 py-3">
                                        <span className="block font-semibold">{p.nama}</span>
                                        <span className="block text-sm">
                                            NIK <span className="font-mono">{p.nik ?? DIHAPUS}</span> · {p.usia} tahun
                                            {p.balita && ' · balita'}
                                        </span>
                                        {p.usiaNik !== null && (
                                            <span className="text-muted-foreground block text-sm">dikoreksi, hasil hitung NIK {p.usiaNik} tahun</span>
                                        )}
                                        {pendaftaran.usiaBisaDikoreksi && <KoreksiUsia url={url} penumpang={p} />}
                                    </li>
                                ))}
                            </ol>
                        </CardContent>
                    </Card>

                    {fileKk && (
                        <section aria-labelledby="judul-kk" className="space-y-2 xl:sticky xl:top-20 xl:col-start-2 xl:row-span-3 xl:row-start-1">
                            {/* key: dimuat ulang kalau pendaftaran dikirim ulang. Setiap pemuatan tercatat di log audit. */}
                            <PratinjauKk key={`${fileKk}-${pendaftaran.versi}`} src={fileKk} kode={pendaftaran.kode} />
                        </section>
                    )}

                    {pendaftaran.menunggu && (
                        <div className={kiri}>
                            <Keputusan key={url} url={url} versi={pendaftaran.versi} pilihanAlasan={pilihanAlasan} />
                        </div>
                    )}
                    {pendaftaran.bisaDicabut && (
                        <div className={kiri}>
                            <CabutPenerimaan key={url} url={url} pilihanAlasan={pilihanAlasanCabut} />
                        </div>
                    )}
                </div>
            </div>
        </LayoutAdmin>
    );
}
