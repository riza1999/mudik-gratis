import { Head, Link } from '@inertiajs/react';

import { CariPendaftaran } from '@/components/cari-pendaftaran';
import NavigasiHalaman, { type Halaman } from '@/components/navigasi-halaman';
import { BADAN, BARIS, JUDUL_BARIS, KEPALA, SEL, TABEL, TAUTAN_SEL } from '@/components/tabel-kartu';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import LayoutPetugas from '@/layouts/layout-petugas';

type Props = {
    rute: { nama: string; sisaKuota: number };
    menunggu: number;
    antrean: { nomor: number; kode: string; nama: string; jumlahPenumpang: number; diajukan: string }[];
    halaman: Halaman;
};

export default function Rute({ rute, menunggu, antrean, halaman }: Props) {
    return (
        <LayoutPetugas beranda="/verifikator" lebar>
            <Head title={`Antrean ${rute.nama}`} />

            <div className="space-y-4">
                <Link href="/verifikator" className="text-primary inline-flex min-h-11 items-center underline">
                    ← Semua rute
                </Link>
                <h1 className="text-2xl font-bold">Palangkaraya → {rute.nama}</h1>
                <p className="text-muted-foreground text-sm">
                    <strong className="text-foreground">{menunggu} menunggu</strong> · sisa kuota {rute.sisaKuota} kursi
                </p>
                <CariPendaftaran />

                {antrean.length === 0 ? (
                    <p>Tidak ada pendaftaran yang menunggu.</p>
                ) : (
                    <div className="lg:bg-card lg:overflow-x-auto lg:rounded-xl lg:border">
                        <Table role="table" className={TABEL}>
                            <TableHeader role="rowgroup" className={KEPALA}>
                                <TableRow role="row">
                                    {['No.', 'Pendaftar', 'Kode', 'Penumpang', 'Diajukan (WIB)'].map((judul) => (
                                        <TableHead key={judul} role="columnheader" scope="col" className="h-auto px-3 py-2">
                                            {judul}
                                        </TableHead>
                                    ))}
                                </TableRow>
                            </TableHeader>
                            <TableBody role="rowgroup" className={BADAN}>
                                {antrean.map((p) => (
                                    <TableRow key={p.kode} role="row" className={BARIS}>
                                        <TableCell role="cell" data-label="No." className={SEL}>
                                            {p.nomor}
                                        </TableCell>
                                        <TableHead role="rowheader" scope="row" className={JUDUL_BARIS}>
                                            <Link href={`/verifikator/pendaftaran/${p.kode}`} className={TAUTAN_SEL}>
                                                {p.nama}
                                            </Link>
                                        </TableHead>
                                        <TableCell role="cell" data-label="Kode" className={SEL}>
                                            <span className="font-mono">{p.kode}</span>
                                        </TableCell>
                                        <TableCell role="cell" data-label="Penumpang" className={SEL}>
                                            {p.jumlahPenumpang}
                                        </TableCell>
                                        <TableCell role="cell" data-label="Diajukan (WIB)" className={SEL}>
                                            {p.diajukan}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                )}

                <NavigasiHalaman label="Halaman antrean" halaman={halaman} />
            </div>
        </LayoutPetugas>
    );
}
