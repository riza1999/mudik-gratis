import { Head, Link, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';

import { BADAN, BARIS, JUDUL_BARIS, KEPALA, SEL, TABEL, TAUTAN_SEL } from '@/components/tabel-kartu';
import { Button } from '@/components/ui/button';
import LayoutAdmin from '@/layouts/layout-admin';

type Saringan = { rute: number | null; status: string | null };
type Props = {
    saringan: Saringan;
    pilihanRute: { id: number; nama: string }[];
    pilihanStatus: { nilai: string; label: string }[];
    daftar: { kode: string; nama: string; rute: string; jumlahPenumpang: number; status: string }[];
    halaman: { kini: number; terakhir: number; sebelumnya: string | null; berikutnya: string | null };
};

const PILIHAN = 'border-input bg-card min-h-11 w-full rounded-md border px-3 text-lg';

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
            <label className="font-semibold">
                Rute
                <select value={rute} onChange={(e) => setRute(e.target.value)} className={PILIHAN}>
                    <option value="">Semua</option>
                    {pilihanRute.map((p) => (
                        <option key={p.id} value={p.id}>
                            {p.nama}
                        </option>
                    ))}
                </select>
            </label>
            <label className="font-semibold">
                Status
                <select value={status} onChange={(e) => setStatus(e.target.value)} className={PILIHAN}>
                    <option value="">Semua</option>
                    {pilihanStatus.map((p) => (
                        <option key={p.nilai} value={p.nilai}>
                            {p.label}
                        </option>
                    ))}
                </select>
            </label>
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
                        <table role="table" className={TABEL}>
                            <thead role="rowgroup" className={KEPALA}>
                                <tr role="row">
                                    {['Kode', 'Pendaftar', 'Rute', 'Penumpang', 'Status'].map((judul) => (
                                        <th key={judul} role="columnheader" scope="col" className="px-3 py-2">
                                            {judul}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody role="rowgroup" className={BADAN}>
                                {daftar.map((p) => (
                                    <tr key={p.kode} role="row" className={BARIS}>
                                        <th role="rowheader" scope="row" className={JUDUL_BARIS}>
                                            <Link href={`/admin/pendaftaran/${p.kode}`} className={`${TAUTAN_SEL} font-mono`}>
                                                {p.kode}
                                            </Link>
                                        </th>
                                        <td role="cell" data-label="Pendaftar" className={SEL}>
                                            {p.nama}
                                        </td>
                                        <td role="cell" data-label="Rute" className={SEL}>
                                            {p.rute}
                                        </td>
                                        <td role="cell" data-label="Penumpang" className={SEL}>
                                            {p.jumlahPenumpang}
                                        </td>
                                        <td role="cell" data-label="Status" className={SEL}>
                                            {p.status}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {/* Juga tampil kalau nomor halaman di URL melewati halaman terakhir. */}
                {(halaman.terakhir > 1 || halaman.sebelumnya) && (
                    <nav aria-label="Halaman pendaftaran" className="flex flex-wrap items-center gap-3">
                        {halaman.sebelumnya && (
                            <Button asChild variant="outline">
                                <Link href={halaman.sebelumnya}>← Sebelumnya</Link>
                            </Button>
                        )}
                        <span className="text-sm">
                            Halaman {halaman.kini} dari {halaman.terakhir}
                        </span>
                        {halaman.berikutnya && (
                            <Button asChild variant="outline">
                                <Link href={halaman.berikutnya}>Berikutnya →</Link>
                            </Button>
                        )}
                    </nav>
                )}
            </div>
        </LayoutAdmin>
    );
}
