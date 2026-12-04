import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { Galat, Isian } from '@/components/isian';
import { Konfirmasi } from '@/components/konfirmasi';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import LayoutAdmin from '@/layouts/layout-admin';
import { useBersihkanGalat } from '@/lib/use-bersihkan-galat';

type Rute = { id: number; nama: string; dipakai: boolean };

function BarisRute({ rute }: { rute: Rute }) {
    const { data, setData, put, processing, errors, clearErrors } = useForm({ nama: rute.nama });
    const hapus = useForm<{ rute?: string }>({});
    useBersihkanGalat({ clearErrors: () => clearErrors() }, hapus);

    function simpan(e: FormEvent) {
        e.preventDefault();
        put(`/admin/rute/${rute.id}`, { preserveScroll: true });
    }

    return (
        <li className="space-y-1 py-3">
            <form onSubmit={simpan} className="flex flex-wrap items-start gap-2">
                <Isian
                    id={`nama-${rute.id}`}
                    label={`Nama rute ${rute.nama}`}
                    value={data.nama}
                    galat={errors.nama}
                    onChange={(v) => setData('nama', v)}
                    required
                    maxLength={50}
                    className="w-full sm:w-auto sm:flex-1"
                />
                <Button type="submit" variant="outline" disabled={processing} className="sm:mt-7">
                    {processing ? 'Menyimpan…' : 'Simpan'}
                </Button>
                {!rute.dipakai && (
                    <Konfirmasi
                        pemicu="Hapus"
                        judul={`Hapus rute ${rute.nama}?`}
                        akibat="Rute ini hilang dari daftar dan tidak bisa dipilih di program mana pun."
                        lanjut="Hapus rute"
                        disabled={hapus.processing}
                        onLanjut={() => hapus.delete(`/admin/rute/${rute.id}`, { preserveScroll: true })}
                        className="sm:mt-7"
                    />
                )}
            </form>
            {rute.dipakai && <p className="text-muted-foreground text-sm">Sudah dipakai program, jadi tidak bisa dihapus.</p>}
            <Galat pesan={hapus.errors.rute} />
        </li>
    );
}

function TambahRute() {
    const { data, setData, post, processing, errors, reset, clearErrors } = useForm({ nama: '' });
    useBersihkanGalat({ clearErrors: () => clearErrors() });

    function kirim(e: FormEvent) {
        e.preventDefault();
        post('/admin/rute', { preserveScroll: true, onSuccess: () => reset() });
    }

    return (
        <form onSubmit={kirim} className="flex flex-wrap items-start gap-2">
            <Isian id="nama-baru" label="Nama rute baru" value={data.nama} galat={errors.nama} onChange={(v) => setData('nama', v)} required maxLength={50} className="w-full sm:w-auto sm:flex-1" />
            <Button type="submit" variant="aksi" disabled={processing} className="sm:mt-7">
                {processing ? 'Menambah…' : 'Tambah rute'}
            </Button>
        </form>
    );
}

export default function HalamanRute({ daftarRute }: { daftarRute: Rute[] }) {
    return (
        <LayoutAdmin>
            <Head title="Rute" />

            <div className="max-w-2xl space-y-4">
                <h1 className="text-2xl font-bold">Daftar rute dari Palangkaraya</h1>
                <p>Rute yang dilayani dipilih di halaman setiap program. Ganti nama juga berlaku di arsip.</p>

                <Card>
                    <CardContent>
                        <ul className="divide-y">
                            {daftarRute.map((rute) => (
                                <BarisRute key={rute.id} rute={rute} />
                            ))}
                        </ul>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="space-y-3">
                        <h2 className="text-lg font-bold">Tambah rute</h2>
                        <TambahRute />
                    </CardContent>
                </Card>
            </div>
        </LayoutAdmin>
    );
}
