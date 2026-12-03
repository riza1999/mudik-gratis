import { Head, Link } from '@inertiajs/react';
import { FileText, MessageCircle } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import LayoutAdmin from '@/layouts/layout-admin';

type Props = {
    pendaftaran: {
        kode: string;
        nama: string;
        status: string;
        alasanPenolakan: string | null;
        rute: string;
        nomorKk: string | null;
        whatsapp: string | null;
        diajukan: string;
    };
    penumpang: { nama: string; nik: string | null; usia: number; balita: boolean; usiaNik: number | null }[];
    ruteId: number;
    arsip: { id: number; nama: string } | null;
    tautanWhatsapp: string | null;
    fileKk: string | null;
};

const KEMBALI = 'text-primary inline-flex min-h-11 items-center underline';
const DIHAPUS = '(dihapus)';

export default function Pendaftaran({ pendaftaran, penumpang, ruteId, arsip, tautanWhatsapp, fileKk }: Props) {
    return (
        <LayoutAdmin bagian={arsip ? '/admin/arsip' : undefined}>
            <Head title={`Pendaftaran ${pendaftaran.kode}`} />

            <div className="space-y-4">
                {arsip ? (
                    // Halaman arsip masih Blade.
                    <a href={`/admin/arsip/${arsip.id}`} className={KEMBALI}>
                        ← Arsip {arsip.nama}
                    </a>
                ) : (
                    <Link href={`/admin/pendaftaran?rute=${ruteId}`} className={KEMBALI}>
                        ← Pendaftaran {pendaftaran.rute}
                    </Link>
                )}
                <h1 className="text-2xl font-bold">
                    {pendaftaran.nama} <span className="text-muted-foreground font-mono text-base font-normal">{pendaftaran.kode}</span>
                </h1>

                <div className="flex flex-wrap gap-3">
                    {tautanWhatsapp && (
                        <Button asChild variant="aksi">
                            <a href={tautanWhatsapp} target="_blank" rel="noopener noreferrer">
                                <MessageCircle aria-hidden />
                                Hubungi lewat WhatsApp
                            </a>
                        </Button>
                    )}
                    {/* Tidak dimuat otomatis: setiap pembukaan file KK tercatat di log audit. */}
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

                <div className="grid items-start gap-4 lg:grid-cols-2">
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
                                <dd className="font-semibold">Palangkaraya → {pendaftaran.rute}</dd>
                                <dt className="text-muted-foreground">Nomor KK</dt>
                                <dd className="font-mono break-all">{pendaftaran.nomorKk ?? DIHAPUS}</dd>
                                <dt className="text-muted-foreground">Nomor WhatsApp</dt>
                                <dd className="font-mono break-all">{pendaftaran.whatsapp ?? DIHAPUS}</dd>
                                <dt className="text-muted-foreground">Diajukan</dt>
                                <dd>{pendaftaran.diajukan} WIB</dd>
                            </dl>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardContent>
                            <h2 className="text-lg font-bold">Penumpang</h2>
                            <ol className="divide-y">
                                {penumpang.map((p, i) => (
                                    <li key={i} className="py-3">
                                        <span className="block font-semibold">{p.nama}</span>
                                        <span className="block text-sm">
                                            NIK <span className="font-mono">{p.nik ?? DIHAPUS}</span> · {p.usia} tahun
                                            {p.balita && ' · balita'}
                                        </span>
                                        {p.usiaNik !== null && (
                                            <span className="text-muted-foreground block text-sm">dikoreksi, hasil hitung NIK {p.usiaNik} tahun</span>
                                        )}
                                    </li>
                                ))}
                            </ol>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </LayoutAdmin>
    );
}
