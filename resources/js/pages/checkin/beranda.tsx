import { Head, Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';

import { RingkasanKehadiran, type Ringkasan } from '@/components/ringkasan-kehadiran';
import { Card, CardContent } from '@/components/ui/card';
import LayoutPetugas from '@/layouts/layout-petugas';

type Props = { daftarRute: { nama: string; bis: { id: number; nomor: string; ringkasan: Ringkasan }[] }[] };

export default function BerandaCheckin({ daftarRute }: Props) {
    return (
        <LayoutPetugas beranda="/checkin">
            <Head title="Petugas check-in" />

            <div className="space-y-6">
                <h1 className="text-2xl font-bold">Pilih bis</h1>

                {daftarRute.length === 0 && <p>Belum ada pembagian bis yang diumumkan.</p>}

                {daftarRute.map((rute) => (
                    <section key={rute.nama} className="space-y-2">
                        <h2 className="text-lg font-bold">{rute.nama}</h2>
                        <ul className="space-y-2">
                            {rute.bis.map((bis) => (
                                <li key={bis.id}>
                                    <Link href={`/checkin/bis/${bis.id}`} className="block">
                                        <Card className="hover:bg-accent">
                                            <CardContent className="flex items-center justify-between gap-3">
                                                <span className="space-y-2">
                                                    <span className="text-primary block text-xl font-bold">Bis {bis.nomor}</span>
                                                    <RingkasanKehadiran ringkasan={bis.ringkasan} />
                                                </span>
                                                <ChevronRight aria-hidden className="text-primary size-6 shrink-0" />
                                            </CardContent>
                                        </Card>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </section>
                ))}
            </div>
        </LayoutPetugas>
    );
}
