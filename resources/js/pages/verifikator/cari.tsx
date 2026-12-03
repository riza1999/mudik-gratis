import { Head, Link } from '@inertiajs/react';

import { CariPendaftaran } from '@/components/cari-pendaftaran';
import { Card, CardContent } from '@/components/ui/card';
import LayoutPetugas from '@/layouts/layout-petugas';

type Props = { cari: string; hasil: { kode: string; nama: string; rute: string; status: string }[] };

export default function Cari({ cari, hasil }: Props) {
    return (
        <LayoutPetugas beranda="/verifikator" lebar>
            <Head title="Cari pendaftaran" />

            <div className="space-y-5">
                <Link href="/verifikator" className="text-primary inline-flex min-h-11 items-center underline">
                    ← Antrean
                </Link>
                <h1 className="text-2xl font-bold">Cari pendaftaran</h1>
                {/* key: isian ikut berganti saat kata cari di URL berganti. */}
                <CariPendaftaran key={cari} awal={cari} />

                {hasil.length === 0 ? (
                    <p>Tidak ada pendaftaran yang cocok dengan “{cari}”.</p>
                ) : (
                    <Card className="max-w-xl">
                        <CardContent>
                            <ul className="divide-y">
                                {hasil.map((p) => (
                                    <li key={p.kode} className="py-1">
                                        <Link href={`/verifikator/pendaftaran/${p.kode}`} className="text-primary flex min-h-11 flex-col justify-center">
                                            <span className="font-semibold underline">{p.nama}</span>
                                            <span className="text-muted-foreground text-sm">
                                                {p.kode} · {p.rute} · {p.status}
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </CardContent>
                    </Card>
                )}
            </div>
        </LayoutPetugas>
    );
}
