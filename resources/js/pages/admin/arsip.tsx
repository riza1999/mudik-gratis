import { Head, Link } from '@inertiajs/react';

import NavigasiHalaman, { type Halaman } from '@/components/navigasi-halaman';
import { BADAN, BARIS, JUDUL_BARIS, KEPALA, SEL, TABEL, TAUTAN_SEL } from '@/components/tabel-kartu';
import TabelRute, { type RingkasanRute } from '@/components/tabel-rute';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import LayoutAdmin from '@/layouts/layout-admin';

type Props = {
    program: {
        nama: string;
        diarsipkanPada: string;
        dianonimkanPada: string | null;
        bukaPada: string;
        tutupPada: string;
        tanggalBerangkat: string;
    };
    daftarStatus: { nilai: string; label: string }[];
    daftarRute: RingkasanRute[];
    daftar: { kode: string; nama: string; rute: string; jumlahPenumpang: number; status: string; bis: string | null }[];
    halaman: Halaman;
};

export default function Arsip({ program, daftarStatus, daftarRute, daftar, halaman }: Props) {
    return (
        <LayoutAdmin bagian="/admin/program">
            <Head title={`Arsip ${program.nama}`} />

            <div className="space-y-4">
                <Link href="/admin/program" className="text-primary inline-flex min-h-11 items-center underline">
                    ← Daftar program
                </Link>
                <h1 className="text-2xl font-bold">{program.nama}</h1>
                <p>
                    Hanya-baca. Diarsipkan {program.diarsipkanPada} WIB; file KK sudah dihapus.
                    {program.dianonimkanPada && ` Data pribadi sudah dihapus ${program.dianonimkanPada}.`}
                </p>
                <dl className="grid gap-x-4 sm:grid-cols-[auto_1fr] sm:gap-y-2 max-sm:[&_dd]:mb-2">
                    <dt className="text-muted-foreground">Jadwal pendaftaran</dt>
                    <dd>
                        {program.bukaPada} sampai {program.tutupPada} WIB
                    </dd>
                    <dt className="text-muted-foreground">Tanggal keberangkatan</dt>
                    <dd>{program.tanggalBerangkat}</dd>
                </dl>

                <h2 className="text-lg font-bold">Ringkasan per rute</h2>
                <TabelRute daftarStatus={daftarStatus} daftarRute={daftarRute} />

                <h2 className="text-lg font-bold">Pendaftaran</h2>
                {daftar.length === 0 ? (
                    <p>Tidak ada pendaftaran.</p>
                ) : (
                    <div className="lg:bg-card lg:overflow-x-auto lg:rounded-xl lg:border">
                        <Table role="table" className={TABEL}>
                            <TableHeader role="rowgroup" className={KEPALA}>
                                <TableRow role="row">
                                    {['Kode', 'Pendaftar', 'Rute', 'Penumpang', 'Status', 'Bis'].map((judul) => (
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
                                        <TableCell role="cell" data-label="Bis" className={SEL}>
                                            {p.bis ?? '—'}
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
