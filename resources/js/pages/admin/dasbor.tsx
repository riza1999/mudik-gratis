import { Head, Link } from '@inertiajs/react';

import { BADAN, BARIS, JUDUL_BARIS, KEPALA, SEL, TABEL, TAUTAN_SEL } from '@/components/tabel-kartu';
import LayoutAdmin from '@/layouts/layout-admin';

type Props = {
    program: { nama: string; jadwal: string; ditutupManual: boolean } | null;
    daftarStatus: { nilai: string; label: string }[];
    daftarRute: {
        id: number;
        nama: string;
        pendaftar: number;
        status: Record<string, number>;
        kursiTerpakai: number;
        kuota: number;
        sisaKuota: number;
    }[];
};

export default function Dasbor({ program, daftarStatus, daftarRute }: Props) {
    return (
        <LayoutAdmin>
            <Head title="Admin" />

            <div className="space-y-4">
                <h1 className="text-2xl font-bold">Dasbor per rute</h1>
                {program ? (
                    <p>
                        <strong>{program.nama}</strong> · jadwal pendaftaran {program.jadwal}
                        {program.ditutupManual && ' (tutup manual)'}
                    </p>
                ) : (
                    <p>
                        Belum ada program aktif.{' '}
                        <a href="/admin/program" className="text-primary underline">
                            Buat program
                        </a>
                        .
                    </p>
                )}
                <p className="text-muted-foreground text-sm">
                    Pendaftar dan kolom status menghitung pendaftaran (satu per KK). Kursi terpakai menghitung penumpang bukan balita dari pendaftaran diterima.
                </p>

                <div className="lg:bg-card lg:overflow-x-auto lg:rounded-xl lg:border">
                    <table role="table" className={TABEL}>
                        <thead role="rowgroup" className={KEPALA}>
                            <tr role="row">
                                {['Rute', 'Pendaftar', ...daftarStatus.map((s) => s.label), 'Kursi terpakai', 'Kuota', 'Kuota tersisa'].map((judul) => (
                                    <th key={judul} role="columnheader" scope="col" className="px-3 py-2">
                                        {judul}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody role="rowgroup" className={BADAN}>
                            {daftarRute.map((rute) => (
                                <tr key={rute.id} role="row" className={BARIS}>
                                    <th role="rowheader" scope="row" className={JUDUL_BARIS}>
                                        {rute.nama}
                                    </th>
                                    <td role="cell" data-label="Pendaftar" className={SEL}>
                                        <Link
                                            href={`/admin/pendaftaran?rute=${rute.id}`}
                                            aria-label={`${rute.pendaftar} pendaftar rute ${rute.nama}`}
                                            className={TAUTAN_SEL}
                                        >
                                            {rute.pendaftar}
                                        </Link>
                                    </td>
                                    {daftarStatus.map((s) => (
                                        <td key={s.nilai} role="cell" data-label={s.label} className={SEL}>
                                            <Link
                                                href={`/admin/pendaftaran?rute=${rute.id}&status=${s.nilai}`}
                                                aria-label={`${rute.status[s.nilai]} ${s.label.toLowerCase()} rute ${rute.nama}`}
                                                className={TAUTAN_SEL}
                                            >
                                                {rute.status[s.nilai]}
                                            </Link>
                                        </td>
                                    ))}
                                    <td role="cell" data-label="Kursi terpakai" className={SEL}>
                                        {rute.kursiTerpakai}
                                    </td>
                                    <td role="cell" data-label="Kuota" className={SEL}>
                                        {rute.kuota}
                                    </td>
                                    <td role="cell" data-label="Kuota tersisa" className={SEL}>
                                        {rute.sisaKuota}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </LayoutAdmin>
    );
}
