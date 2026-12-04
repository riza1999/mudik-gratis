import { Head, Link, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';

import { BADAN, BARIS, JUDUL_BARIS, KEPALA, SEL, TABEL, TAUTAN_SEL } from '@/components/tabel-kartu';
import { ISIAN, LABEL } from '@/components/isian';
import NavigasiHalaman, { type Halaman } from '@/components/navigasi-halaman';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import LayoutAdmin from '@/layouts/layout-admin';

type Saringan = { rute: number | null; status: string | null };
type Props = {
    saringan: Saringan;
    pilihanRute: { id: number; nama: string }[];
    pilihanStatus: { nilai: string; label: string }[];
    daftar: { kode: string; nama: string; rute: string; jumlahPenumpang: number; status: string }[];
    halaman: Halaman;
};

function Saring({ saringan, pilihanRute, pilihanStatus }: Pick<Props, 'saringan' | 'pilihanRute' | 'pilihanStatus'>) {
    const [rute, setRute] = useState(String(saringan.rute ?? ''));
    const [status, setStatus] = useState(saringan.status ?? '');
    const [sibuk, setSibuk] = useState(false);

    function kirim(e: FormEvent) {
        e.preventDefault();
        // Saringan kosong tidak ikut di URL; halaman kembali ke 1.
        const isian = Object.fromEntries(Object.entries({ rute, status }).filter(([, nilai]) => nilai !== ''));
        router.get('/admin/pendaftaran', isian, { onStart: () => setSibuk(true), onFinish: () => setSibuk(false) });
    }

    return (
        <form onSubmit={kirim} className="grid items-end gap-3 sm:grid-cols-[1fr_1fr_auto] lg:max-w-2xl">
            <Label className={LABEL}>
                Rute
                <NativeSelect value={rute} onChange={(e) => setRute(e.target.value)} className={ISIAN}>
                    <option value="">Semua</option>
                    {pilihanRute.map((p) => (
                        <option key={p.id} value={p.id}>
                            {p.nama}
                        </option>
                    ))}
                </NativeSelect>
            </Label>
            <Label className={LABEL}>
                Status
                <NativeSelect value={status} onChange={(e) => setStatus(e.target.value)} className={ISIAN}>
                    <option value="">Semua</option>
                    {pilihanStatus.map((p) => (
                        <option key={p.nilai} value={p.nilai}>
                            {p.label}
                        </option>
                    ))}
                </NativeSelect>
            </Label>
            <Button type="submit" variant="aksi" disabled={sibuk}>
                {sibuk ? 'Menyaring…' : 'Saring'}
            </Button>
        </form>
    );
}

export default function PendaftaranDaftar({ saringan, pilihanRute, pilihanStatus, daftar, halaman }: Props) {
    return (
        <LayoutAdmin>
            <Head title="Pendaftaran" />

            <div className="space-y-4">
                <h1 className="text-2xl font-bold">Pendaftaran</h1>
                {/* key: isian ikut berganti saat saringan di URL berganti. */}
                <Saring key={`${saringan.rute}-${saringan.status}`} saringan={saringan} pilihanRute={pilihanRute} pilihanStatus={pilihanStatus} />

                {daftar.length === 0 ? (
                    <p>Tidak ada pendaftaran.</p>
                ) : (
                    <div className="lg:bg-card lg:overflow-x-auto lg:rounded-xl lg:border">
                        <Table role="table" className={TABEL}>
                            <TableHeader role="rowgroup" className={KEPALA}>
                                <TableRow role="row">
                                    {['Kode', 'Pendaftar', 'Rute', 'Penumpang', 'Status'].map((judul) => (
                                        <TableHead key={judul} role="columnheader" scope="col" className="h-auto px-3 py-2">
                                            {judul}
                                        </TableHead>
                                    ))}
                                </TableRow>
                            </TableHeader>
                            <TableBody role="rowgroup" className={BADAN}>
                                {daftar.map((p) => (
                                    <TableRow key={p.kode} role="row" className={BARIS}>
                                        <TableHead role="rowheader" scope="row" className={JUDUL_BARIS}>
                                            <Link href={`/admin/pendaftaran/${p.kode}`} className={`${TAUTAN_SEL} font-mono`}>
                                                {p.kode}
                                            </Link>
                                        </TableHead>
                                        <TableCell role="cell" data-label="Pendaftar" className={SEL}>
                                            {p.nama}
                                        </TableCell>
                                        <TableCell role="cell" data-label="Rute" className={SEL}>
                                            {p.rute}
                                        </TableCell>
                                        <TableCell role="cell" data-label="Penumpang" className={SEL}>
                                            {p.jumlahPenumpang}
                                        </TableCell>
                                        <TableCell role="cell" data-label="Status" className={SEL}>
                                            {p.status}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                )}

                <NavigasiHalaman label="Halaman pendaftaran" halaman={halaman} />
            </div>
        </LayoutAdmin>
    );
}
