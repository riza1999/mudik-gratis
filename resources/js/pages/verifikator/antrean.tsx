import { Head, Link } from '@inertiajs/react';

import { CariPendaftaran } from '@/components/cari-pendaftaran';
import { Card, CardContent } from '@/components/ui/card';
import LayoutPetugas from '@/layouts/layout-petugas';

type Props = {
    daftarRute: {
        nama: string;
        sisaKuota: number;
        antrean: { kode: string; nama: string; jumlahPenumpang: number; diajukan: string }[];
    }[];
};

export default function Antrean({ daftarRute }: Props) {
    return (
        <LayoutPetugas beranda="/verifikator" lebar>
            <Head title="Verifikator" />

            <div className="space-y-5">
                <h1 className="text-2xl font-bold">Antrean menunggu verifikasi</h1>
                <CariPendaftaran />

                <div className="grid items-start gap-4 md:grid-cols-2">
                    {daftarRute.map((rute) => (
                        <Card key={rute.nama}>
                            <CardContent className="space-y-3">
                                <h2 className="text-lg font-bold">Palangkaraya → {rute.nama}</h2>
                                <p className="text-muted-foreground text-sm">
                                    <strong className="text-foreground">{rute.antrean.length} menunggu</strong> · sisa kuota {rute.sisaKuota} kursi
                                </p>
                                {rute.antrean.length === 0 ? (
                                    <p className="text-sm">Tidak ada pendaftaran yang menunggu.</p>
                                ) : (
                                    <ol className="list-decimal divide-y pl-6">
                                        {rute.antrean.map((p) => (
                                            <li key={p.kode} className="py-1">
                                                <Link href={`/verifikator/pendaftaran/${p.kode}`} className="text-primary flex min-h-11 flex-col justify-center">
                                                    <span className="font-semibold underline">{p.nama}</span>
                                                    <span className="text-muted-foreground text-sm">
                                                        {p.kode} · {p.jumlahPenumpang} penumpang · diajukan {p.diajukan}
                                                    </span>
                                                </Link>
                                            </li>
                                        ))}
                                    </ol>
                                )}
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </div>
        </LayoutPetugas>
    );
}
