import { Head, Link } from '@inertiajs/react';

import { CariPendaftaran } from '@/components/cari-pendaftaran';
import { Card, CardContent } from '@/components/ui/card';
import LayoutPetugas from '@/layouts/layout-petugas';

type Props = {
    daftarRute: { id: number; nama: string; sisaKuota: number; menunggu: number; terlama: string | null }[];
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
                        <Link key={rute.id} href={`/verifikator/rute/${rute.id}`} className="block">
                            <Card className="hover:border-primary">
                                <CardContent className="space-y-2">
                                    <h2 className="text-primary text-lg font-bold underline">Palangkaraya → {rute.nama}</h2>
                                    <p className="text-muted-foreground text-sm">
                                        <strong className="text-foreground">{rute.menunggu} menunggu</strong> · sisa kuota {rute.sisaKuota} kursi
                                    </p>
                                    <p className="text-sm">
                                        {rute.terlama ? `Terlama diajukan ${rute.terlama}` : 'Tidak ada pendaftaran yang menunggu.'}
                                    </p>
                                </CardContent>
                            </Card>
                        </Link>
                    ))}
                </div>
            </div>
        </LayoutPetugas>
    );
}
