import { Head, Link } from '@inertiajs/react';

import { Card, CardContent } from '@/components/ui/card';
import LayoutAdmin from '@/layouts/layout-admin';

type Rute = { id: number; nama: string; diterima: number; menunggu: number; dibuatPada: string | null; diumumkanPada: string | null };

function keadaan(rute: Rute) {
    if (rute.diumumkanPada) return `Diumumkan ${rute.diumumkanPada}`;

    return rute.dibuatPada ? `Draf dibuat ${rute.dibuatPada}` : 'Belum ada pembagian';
}

export default function PembagianDaftar({ daftarRute }: { daftarRute: Rute[] }) {
    return (
        <LayoutAdmin>
            <Head title="Pembagian bis" />

            <div className="max-w-3xl space-y-4">
                <h1 className="text-2xl font-bold">Pembagian bis</h1>
                <ul className="space-y-3">
                    {daftarRute.map((rute) => (
                        <li key={rute.id}>
                            <Card>
                                <CardContent>
                                    <Link href={`/admin/pembagian/${rute.id}`} className="text-primary inline-flex min-h-11 items-center text-lg font-bold underline">
                                        {rute.nama}
                                    </Link>
                                    <p>
                                        {rute.diterima} diterima · {rute.menunggu} menunggu · <strong>{keadaan(rute)}</strong>
                                    </p>
                                </CardContent>
                            </Card>
                        </li>
                    ))}
                </ul>
            </div>
        </LayoutAdmin>
    );
}
