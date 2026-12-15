import { Link } from '@inertiajs/react';

import { BADAN, BARIS, JUDUL_BARIS, KEPALA, SEL, TABEL, TAUTAN_SEL } from '@/components/tabel-kartu';
import { Badge } from '@/components/ui/badge';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';

export type RingkasanRute = {
    id: number;
    nama: string;
    pendaftar: number;
    status: Record<string, number>;
    kursiTerpakai: number;
    kuota: number;
    sisaKuota: number;
    ditutup: boolean;
};

type Props = {
    daftarStatus: { nilai: string; label: string }[];
    daftarRute: RingkasanRute[];
    /** Angka menjadi tautan ke daftar pendaftaran; hanya untuk program aktif. */
    tautan?: boolean;
};

/** Ringkasan per rute, dipakai dashboard (program aktif) dan halaman arsip. */
export default function TabelRute({ daftarStatus, daftarRute, tautan = false }: Props) {
    const angka = (nilai: number, href: string, keterangan: string) =>
        tautan ? (
            <Link href={href} aria-label={keterangan} className={TAUTAN_SEL}>
                {nilai}
            </Link>
        ) : (
            nilai
        );

    return (
        <>
            <p className="text-muted-foreground text-sm">
                Pendaftar dan kolom status menghitung pendaftaran (satu per KK). Kursi terpakai menghitung penumpang bukan balita dari pendaftaran diterima.
            </p>
            <div className="lg:bg-card lg:overflow-x-auto lg:rounded-xl lg:border">
                <Table role="table" className={TABEL}>
                    <TableHeader role="rowgroup" className={KEPALA}>
                        <TableRow role="row">
                            {['Rute', 'Pendaftar', ...daftarStatus.map((s) => s.label), 'Kursi terpakai', 'Kuota', 'Kuota tersisa'].map((judul) => (
                                <TableHead key={judul} role="columnheader" scope="col" className="h-auto px-3 py-2">
                                    {judul}
                                </TableHead>
                            ))}
                        </TableRow>
                    </TableHeader>
                    <TableBody role="rowgroup" className={BADAN}>
                        {daftarRute.map((rute) => (
                            <TableRow key={rute.id} role="row" className={BARIS}>
                                <TableHead role="rowheader" scope="row" className={JUDUL_BARIS}>
                                    {rute.nama}
                                    {/* Hanya program aktif: di arsip tanda ini tidak ada gunanya. */}
                                    {tautan && rute.ditutup && (
                                        <Badge variant="bahaya" className="ml-2">
                                            Ditutup
                                        </Badge>
                                    )}
                                </TableHead>
                                <TableCell role="cell" data-label="Pendaftar" className={SEL}>
                                    {angka(rute.pendaftar, `/admin/pendaftaran?rute=${rute.id}`, `${rute.pendaftar} pendaftar rute ${rute.nama}`)}
                                </TableCell>
                                {daftarStatus.map((s) => (
                                    <TableCell key={s.nilai} role="cell" data-label={s.label} className={SEL}>
                                        {angka(
                                            rute.status[s.nilai],
                                            `/admin/pendaftaran?rute=${rute.id}&status=${s.nilai}`,
                                            `${rute.status[s.nilai]} ${s.label.toLowerCase()} rute ${rute.nama}`,
                                        )}
                                    </TableCell>
                                ))}
                                <TableCell role="cell" data-label="Kursi terpakai" className={SEL}>
                                    {rute.kursiTerpakai}
                                </TableCell>
                                <TableCell role="cell" data-label="Kuota" className={SEL}>
                                    {rute.kuota}
                                </TableCell>
                                <TableCell role="cell" data-label="Kuota tersisa" className={SEL}>
                                    {rute.sisaKuota}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </div>
        </>
    );
}
