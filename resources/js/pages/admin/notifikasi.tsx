import { Head, useForm } from '@inertiajs/react';

import { Galat, LABEL } from '@/components/isian';
import { Card, CardContent } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import LayoutAdmin from '@/layouts/layout-admin';

type Saklar = { jenis: string; label: string; aktif: boolean };

function BarisSaklar({ saklar }: { saklar: Saklar }) {
    const { transform, put, processing, errors } = useForm<{ aktif?: boolean }>({});
    const id = `notifikasi-${saklar.jenis}`;

    // Tidak memakai disabled selagi menyimpan: fokus keyboard akan lepas dari saklar.
    function ubah(aktif: boolean) {
        if (processing) return;
        transform(() => ({ aktif }));
        put(`/admin/notifikasi/${saklar.jenis}`, { preserveScroll: true, preserveState: true });
    }

    return (
        <li>
            <div className="flex items-center gap-3">
                <Label htmlFor={id} className={`${LABEL} flex-1 py-3`}>
                    {saklar.label}
                </Label>
                <span aria-hidden className="text-muted-foreground">
                    {saklar.aktif ? 'Aktif' : 'Mati'}
                </span>
                <Switch id={id} checked={saklar.aktif} onCheckedChange={ubah} aria-busy={processing} />
            </div>
            <Galat pesan={errors.aktif} />
        </li>
    );
}

export default function HalamanNotifikasi({ daftar }: { daftar: Saklar[] }) {
    return (
        <LayoutAdmin>
            <Head title="Notifikasi email" />

            <div className="max-w-2xl space-y-4">
                <h1 className="text-2xl font-bold">Notifikasi email</h1>
                <p>Berlaku untuk semua program. Email yang terlewat saat dimatikan tidak dikirim menyusul.</p>

                <Card>
                    <CardContent>
                        <ul className="divide-y">
                            {daftar.map((saklar) => (
                                <BarisSaklar key={saklar.jenis} saklar={saklar} />
                            ))}
                        </ul>
                    </CardContent>
                </Card>
            </div>
        </LayoutAdmin>
    );
}
