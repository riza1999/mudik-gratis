import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { Galat, Isian, ISIAN, LABEL } from '@/components/isian';
import { Konfirmasi } from '@/components/konfirmasi';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import LayoutAdmin from '@/layouts/layout-admin';
import { useBersihkanGalat } from '@/lib/use-bersihkan-galat';

type Akun = { id: number; nama: string; username: string; peran: string; aktif: boolean };
type Props = { daftarAkun: Akun[]; pilihanPeran: { nilai: string; label: string }[] };

function BarisAkun({ akun }: { akun: Akun }) {
    const status = useForm({});
    const sandi = useForm({ password: '' });
    useBersihkanGalat({ clearErrors: () => sandi.clearErrors() });

    function ubahAktif(aktif: boolean) {
        status.transform(() => ({ aktif }));
        status.patch(`/admin/akun/${akun.id}/aktif`, { preserveScroll: 'errors' });
    }

    function ganti(e: FormEvent) {
        e.preventDefault();
        sandi.put(`/admin/akun/${akun.id}/password`, { preserveScroll: 'errors', onSuccess: () => sandi.reset() });
    }

    return (
        <li className="space-y-3 py-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <p>
                    <span className="block font-semibold">{akun.nama}</span>
                    <span className="text-muted-foreground block text-sm">
                        {akun.username} · {akun.peran} · <strong>{akun.aktif ? 'Aktif' : 'Nonaktif'}</strong>
                    </span>
                </p>
                {akun.aktif ? (
                    <Konfirmasi
                        pemicu="Nonaktifkan"
                        judul={`Nonaktifkan akun ${akun.username}?`}
                        akibat={`${akun.nama} tidak bisa masuk lagi sampai akunnya diaktifkan kembali. Kalau sedang masuk, ia dikeluarkan pada tindakan berikutnya.`}
                        lanjut="Nonaktifkan akun"
                        disabled={status.processing}
                        onLanjut={() => ubahAktif(false)}
                    />
                ) : (
                    <Button type="button" variant="outline" disabled={status.processing} onClick={() => ubahAktif(true)}>
                        Aktifkan
                    </Button>
                )}
            </div>
            <form onSubmit={ganti} className="flex flex-wrap items-start gap-2">
                <Isian
                    id={`sandi-${akun.id}`}
                    label={`Kata sandi baru untuk ${akun.username}`}
                    type="password"
                    autoComplete="new-password"
                    minLength={8}
                    required
                    value={sandi.data.password}
                    galat={sandi.errors.password}
                    onChange={(v) => sandi.setData('password', v)}
                    className="min-w-0 flex-1"
                />
                <Button type="submit" variant="outline" disabled={sandi.processing} className="mt-7">
                    {sandi.processing ? 'Mengganti…' : 'Ganti'}
                </Button>
            </form>
        </li>
    );
}

function BuatAkun({ pilihanPeran }: Pick<Props, 'pilihanPeran'>) {
    const { data, setData, post, processing, errors, reset, clearErrors } = useForm({ name: '', username: '', peran: pilihanPeran[0].nilai, password: '' });

    useBersihkanGalat({ clearErrors: () => clearErrors() });

    function kirim(e: FormEvent) {
        e.preventDefault();
        post('/admin/akun', { preserveScroll: 'errors', onSuccess: () => reset() });
    }

    return (
        <form onSubmit={kirim} className="space-y-3">
            <Isian id="name" label="Nama" value={data.name} galat={errors.name} onChange={(v) => setData('name', v)} required maxLength={100} />
            <Isian id="username" label="Username" value={data.username} galat={errors.username} onChange={(v) => setData('username', v)} required maxLength={50} autoComplete="off" />
            <div className="space-y-1">
                <Label htmlFor="peran" className={LABEL}>
                    Peran
                </Label>
                <NativeSelect id="peran" value={data.peran} onChange={(e) => setData('peran', e.target.value)} aria-invalid={!!errors.peran} aria-describedby={errors.peran ? 'galat-peran' : undefined} className={ISIAN}>
                    {pilihanPeran.map((p) => (
                        <option key={p.nilai} value={p.nilai}>
                            {p.label}
                        </option>
                    ))}
                </NativeSelect>
                <Galat id="galat-peran" pesan={errors.peran} />
            </div>
            <Isian
                id="password"
                label="Kata sandi"
                type="password"
                autoComplete="new-password"
                minLength={8}
                required
                value={data.password}
                galat={errors.password}
                onChange={(v) => setData('password', v)}
            />
            <Button type="submit" variant="aksi" disabled={processing}>
                {processing ? 'Membuat…' : 'Buat akun'}
            </Button>
        </form>
    );
}

export default function HalamanAkun({ daftarAkun, pilihanPeran }: Props) {
    return (
        <LayoutAdmin>
            <Head title="Akun petugas" />

            <div className="max-w-2xl space-y-4">
                <h1 className="text-2xl font-bold">Akun verifikator dan petugas check-in</h1>

                <Card>
                    <CardContent>
                        {daftarAkun.length === 0 ? (
                            <p>Belum ada akun verifikator atau petugas check-in.</p>
                        ) : (
                            <ul className="divide-y">
                                {daftarAkun.map((akun) => (
                                    <BarisAkun key={akun.id} akun={akun} />
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="space-y-3">
                        <h2 className="text-lg font-bold">Buat akun</h2>
                        <BuatAkun pilihanPeran={pilihanPeran} />
                    </CardContent>
                </Card>
            </div>
        </LayoutAdmin>
    );
}
