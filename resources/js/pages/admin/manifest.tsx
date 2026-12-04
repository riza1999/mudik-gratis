import { Head, Link } from '@inertiajs/react';

import { BADAN, BARIS, JUDUL_BARIS, KEPALA, SEL, TABEL } from '@/components/tabel-kartu';
import { Button } from '@/components/ui/button';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import LayoutAdmin from '@/layouts/layout-admin';

type Penumpang = { no: number; kode: string; nama: string; usia: number; balita: boolean; nik: string };
type Props = {
    rute: { id: number; nama: string };
    daftarBis: { id: number; nomor: string; penumpang: Penumpang[] }[];
};

// Tautan biasa: berkas diunduh browser, bukan navigasi Inertia.
function Unduh({ url, apa }: { url: string; apa: string }) {
    return (
        <p className="flex flex-wrap gap-2">
            <Button asChild variant="outline">
                <a href={`${url}/pdf`}>Unduh PDF {apa}</a>
            </Button>
            <Button asChild variant="outline">
                <a href={`${url}/xlsx`}>Unduh Excel {apa}</a>
            </Button>
        </p>
    );
}

export default function Manifest({ rute, daftarBis }: Props) {
    return (
        <LayoutAdmin bagian="/admin/pembagian">
            <Head title={`Manifest ${rute.nama}`} />

            <div className="space-y-4">
                <Link href={`/admin/pembagian/${rute.id}`} className="text-primary inline-flex min-h-11 items-center font-semibold underline">
                    ← Pembagian {rute.nama}
                </Link>
                <h1 className="text-2xl font-bold">Manifest Palangkaraya → {rute.nama}</h1>
                <Unduh url={`/admin/manifest/${rute.id}`} apa="seluruh rute" />

                {daftarBis.map((bis) => (
                    <section key={bis.id} className="space-y-2">
                        <h2 className="text-lg font-bold">
                            Bis {bis.nomor} <span className="text-muted-foreground text-base font-normal">({bis.penumpang.length} penumpang)</span>
                        </h2>
                        <Unduh url={`/admin/manifest/bis/${bis.id}`} apa={`bis ${bis.nomor}`} />
                        {bis.penumpang.length === 0 ? (
                            <p>Kosong.</p>
                        ) : (
                            <div className="lg:bg-card lg:overflow-x-auto lg:rounded-xl lg:border">
                                <Table role="table" className={TABEL}>
                                    <TableHeader role="rowgroup" className={KEPALA}>
                                        <TableRow role="row">
                                            {['No', 'Kode', 'Nama', 'Usia', 'Balita', 'NIK'].map((judul) => (
                                                <TableHead key={judul} role="columnheader" scope="col" className="h-auto px-3 py-2">
                                                    {judul}
                                                </TableHead>
                                            ))}
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody role="rowgroup" className={BADAN}>
                                        {bis.penumpang.map((p) => (
                                            <TableRow key={p.no} role="row" className={BARIS}>
                                                <TableHead role="rowheader" scope="row" className={JUDUL_BARIS}>
                                                    <span className="lg:hidden">No </span>
                                                    {p.no}
                                                </TableHead>
                                                <TableCell role="cell" data-label="Kode" className={`${SEL} font-mono`}>
                                                    {p.kode}
                                                </TableCell>
                                                <TableCell role="cell" data-label="Nama" className={SEL}>
                                                    {p.nama}
                                                </TableCell>
                                                <TableCell role="cell" data-label="Usia" className={SEL}>
                                                    {p.usia}
                                                </TableCell>
                                                <TableCell role="cell" data-label="Balita" className={SEL}>
                                                    {p.balita ? 'Balita' : '—'}
                                                </TableCell>
                                                <TableCell role="cell" data-label="NIK" className={`${SEL} font-mono`}>
                                                    {p.nik}
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>
                        )}
                    </section>
                ))}
            </div>
        </LayoutAdmin>
    );
}
