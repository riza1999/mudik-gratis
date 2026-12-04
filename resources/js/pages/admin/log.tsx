import { Head, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';

import { Galat, ISIAN, Isian, LABEL } from '@/components/isian';
import NavigasiHalaman, { type Halaman } from '@/components/navigasi-halaman';
import { BADAN, BARIS, JUDUL_BARIS, KEPALA, SEL, TABEL } from '@/components/tabel-kartu';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import LayoutAdmin from '@/layouts/layout-admin';

type NamaSaringan = 'pengguna' | 'aksi' | 'dari' | 'sampai';
type Props = {
    catatan: { id: number; waktu: string; pengguna: string | null; aksi: string; objek: string; ringkasan: string | null }[];
    halaman: Halaman;
    saringan: { pengguna: number | null; aksi: string | null; dari: string | null; sampai: string | null };
    galatSaring: Partial<Record<NamaSaringan, string>>;
    pilihanPengguna: { id: number; label: string }[];
    pilihanAksi: { nilai: string; label: string }[];
};

function Saring({ saringan, galatSaring, pilihanPengguna, pilihanAksi }: Omit<Props, 'catatan' | 'halaman'>) {
    const [isian, setIsian] = useState({
        pengguna: String(saringan.pengguna ?? ''),
        aksi: saringan.aksi ?? '',
        dari: saringan.dari ?? '',
        sampai: saringan.sampai ?? '',
    });
    const [sibuk, setSibuk] = useState(false);
    const ubah = (nama: NamaSaringan) => (nilai: string) => setIsian((lama) => ({ ...lama, [nama]: nilai }));

    function kirim(e: FormEvent) {
        e.preventDefault();
        // Saringan kosong tidak ikut di URL; halaman kembali ke 1.
        const query = Object.fromEntries(Object.entries(isian).filter(([, nilai]) => nilai !== ''));
        router.get('/admin/log', query, { onStart: () => setSibuk(true), onFinish: () => setSibuk(false) });
    }

    const pilihan = (nama: 'pengguna' | 'aksi', label: string, daftar: { nilai: string; label: string }[]) => (
        <div className="space-y-1">
            <Label htmlFor={nama} className={LABEL}>
                {label}
            </Label>
            <NativeSelect
                id={nama}
                value={isian[nama]}
                onChange={(e) => ubah(nama)(e.target.value)}
                aria-invalid={!!galatSaring[nama]}
                aria-describedby={galatSaring[nama] ? `galat-${nama}` : undefined}
                className={ISIAN}
            >
                <option value="">Semua</option>
                {daftar.map((p) => (
                    <option key={p.nilai} value={p.nilai}>
                        {p.label}
                    </option>
                ))}
            </NativeSelect>
            <Galat id={`galat-${nama}`} pesan={galatSaring[nama]} />
        </div>
    );

    return (
        <form onSubmit={kirim} className="grid items-start gap-3 sm:grid-cols-2 xl:grid-cols-[1fr_1fr_1fr_1fr_auto]">
            {pilihan(
                'pengguna',
                'Pengguna',
                pilihanPengguna.map((p) => ({ nilai: String(p.id), label: p.label })),
            )}
            {pilihan('aksi', 'Aksi', pilihanAksi)}
            <Isian id="dari" label="Dari tanggal" type="date" value={isian.dari} onChange={ubah('dari')} galat={galatSaring.dari} />
            <Isian id="sampai" label="Sampai tanggal" type="date" value={isian.sampai} onChange={ubah('sampai')} galat={galatSaring.sampai} />
            <Button type="submit" variant="aksi" disabled={sibuk} className="xl:mt-7">
                {sibuk ? 'Menyaring…' : 'Saring'}
            </Button>
        </form>
    );
}

export default function Log({ catatan, halaman, ...saring }: Props) {
    return (
        <LayoutAdmin>
            <Head title="Log audit" />

            <div className="space-y-4">
                <h1 className="text-2xl font-bold">Log audit</h1>
                {/* key: isian dan galat ikut berganti saat saringan di URL berganti. */}
                <Saring key={JSON.stringify(saring.saringan)} {...saring} />

                {catatan.length === 0 ? (
                    <p>Tidak ada catatan.</p>
                ) : (
                    <div className="lg:bg-card lg:overflow-x-auto lg:rounded-xl lg:border">
                        <Table role="table" className={TABEL}>
                            <TableHeader role="rowgroup" className={KEPALA}>
                                <TableRow role="row">
                                    {['Waktu', 'Pengguna', 'Aksi', 'Objek', 'Ringkasan'].map((judul) => (
                                        <TableHead key={judul} role="columnheader" scope="col" className="h-auto px-3 py-2">
                                            {judul}
                                        </TableHead>
                                    ))}
                                </TableRow>
                            </TableHeader>
                            <TableBody role="rowgroup" className={BADAN}>
                                {catatan.map((c) => (
                                    <TableRow key={c.id} role="row" className={BARIS}>
                                        <TableHead role="rowheader" scope="row" className={`${JUDUL_BARIS} lg:font-normal lg:whitespace-nowrap`}>
                                            {c.waktu}
                                        </TableHead>
                                        <TableCell role="cell" data-label="Pengguna" className={SEL}>
                                            {c.pengguna ?? '—'}
                                        </TableCell>
                                        <TableCell role="cell" data-label="Aksi" className={SEL}>
                                            {c.aksi}
                                        </TableCell>
                                        <TableCell role="cell" data-label="Objek" className={`${SEL} wrap-anywhere max-lg:before:shrink-0`}>
                                            {c.objek}
                                        </TableCell>
                                        <TableCell role="cell" data-label="Ringkasan" className={`${SEL} wrap-anywhere max-lg:before:shrink-0`}>
                                            {c.ringkasan ?? '—'}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                )}

                <NavigasiHalaman label="Halaman log" halaman={halaman} teks={['Lebih baru', 'Lebih lama']} />
            </div>
        </LayoutAdmin>
    );
}
