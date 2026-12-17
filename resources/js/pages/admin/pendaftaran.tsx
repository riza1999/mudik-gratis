import { Head, Link, usePage } from '@inertiajs/react';
import { CircleX } from 'lucide-react';

import { CabutPenerimaan, Keputusan, KoreksiUsia } from '@/components/keputusan';
import { PratinjauKk } from '@/components/pratinjau-kk';
import { RuangVerifikasi } from '@/components/ruang-verifikasi';
import { TombolWhatsapp } from '@/components/tombol-whatsapp';
import { UbahEmail } from '@/components/ubah-email';
import { Alert } from '@/components/ui/alert';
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
        email: string | null;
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

    return (
        <LayoutAdmin bagian={arsip ? '/admin/program' : undefined}>
            <Head title={`Pendaftaran ${pendaftaran.kode}`} />

            <div className="-my-3 space-y-3">
                <div className="flex flex-wrap items-center gap-x-4 gap-y-2">
                    {arsip ? (
                        <Link href={`/admin/program/${arsip.id}`} className={KEMBALI}>
                            ← Arsip {arsip.nama}
                        </Link>
                    ) : (
                        <Link href={`/admin/pendaftaran?rute=${ruteId}`} className={KEMBALI}>
                            ← Pendaftaran {pendaftaran.rute}
                        </Link>
                    )}
                    <h1 className="mr-auto text-2xl font-bold">
                        {pendaftaran.nama} <span className="text-muted-foreground font-mono text-base font-normal">{pendaftaran.kode}</span>
                    </h1>
                    {tautanWhatsapp && <TombolWhatsapp href={tautanWhatsapp} />}
                </div>
                {galat && (
                    <Alert variant="bahaya" role="alert">
                        <CircleX aria-hidden />
                        <p className="font-semibold">{galat}</p>
                    </Alert>
                )}

                <RuangVerifikasi
                    // key: dimuat ulang kalau pendaftaran dikirim ulang. Setiap pemuatan tercatat di log audit.
                    kk={fileKk && <PratinjauKk key={`${fileKk}-${pendaftaran.versi}`} src={fileKk} kode={pendaftaran.kode} />}
                    keputusan={pendaftaran.menunggu && <Keputusan key={url} url={url} versi={pendaftaran.versi} pilihanAlasan={pilihanAlasan} />}
                >
                    {!fileKk && <p>File KK sudah dihapus.</p>}

                    <Card>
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
                                <dt className="text-muted-foreground">Email</dt>
                                <dd>
                                    {/* Nomor KK kosong = sudah dianonimkan. */}
                                    {arsip ? (
                                        <span className="font-mono break-all">
                                            {pendaftaran.email ?? (pendaftaran.nomorKk ? '(belum diisi)' : DIHAPUS)}
                                        </span>
                                    ) : (
                                        <UbahEmail key={url} url={url} email={pendaftaran.email} />
                                    )}
                                </dd>
                                <dt className="text-muted-foreground">Diajukan</dt>
                                <dd>{pendaftaran.diajukan} WIB</dd>
                            </dl>
                        </CardContent>
                    </Card>

                    <Card>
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

                    {pendaftaran.bisaDicabut && (
                        <CabutPenerimaan key={url} url={url} pilihanAlasan={pilihanAlasanCabut} />
                    )}
                </RuangVerifikasi>
            </div>
        </LayoutAdmin>
    );
}
