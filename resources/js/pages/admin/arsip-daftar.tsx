import { Head, Link } from '@inertiajs/react';

import { Card, CardContent } from '@/components/ui/card';
import LayoutAdmin from '@/layouts/layout-admin';

type Props = { daftar: { id: number; nama: string; tanggalBerangkat: string }[] };

export default function ArsipDaftar({ daftar }: Props) {
    return (
        <LayoutAdmin>
            <Head title="Arsip program" />

            <div className="max-w-2xl space-y-4">
                <h1 className="text-2xl font-bold">Arsip program</h1>
                {daftar.length === 0 ? (
                    <p>Belum ada program yang diarsipkan.</p>
                ) : (
                    <Card>
                        <CardContent>
                            <ul className="divide-y">
                                {daftar.map((program) => (
                                    <li key={program.id} className="py-2">
                                        <Link href={`/admin/arsip/${program.id}`} className="text-primary flex min-h-11 items-center font-semibold underline">
                                            {program.nama}
                                        </Link>
                                        <span className="text-muted-foreground text-sm">Berangkat {program.tanggalBerangkat}</span>
                                    </li>
                                ))}
                            </ul>
                        </CardContent>
                    </Card>
                )}
            </div>
        </LayoutAdmin>
    );
}
