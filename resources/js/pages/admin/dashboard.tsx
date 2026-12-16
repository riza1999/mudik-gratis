import { Head } from '@inertiajs/react';

import TabelRute, { type RingkasanRute } from '@/components/tabel-rute';
import LayoutAdmin from '@/layouts/layout-admin';

type Props = {
    program: { nama: string; jadwal: string; ditutupManual: boolean } | null;
    daftarStatus: { nilai: string; label: string }[];
    daftarRute: RingkasanRute[];
};

export default function Dashboard({ program, daftarStatus, daftarRute }: Props) {
    return (
        <LayoutAdmin>
            <Head title="Dashboard" />

            <div className="space-y-4">
                <h1 className="text-2xl font-bold">Dashboard per rute</h1>
                {program ? (
                    <p>
                        <strong>{program.nama}</strong> · jadwal pendaftaran {program.jadwal}
                        {program.ditutupManual && ' (tutup manual)'}
                    </p>
                ) : (
                    <p>
                        Belum ada program aktif.{' '}
                        <a href="/admin/program" className="text-primary underline">
                            Buka daftar program
                        </a>
                        .
                    </p>
                )}
                {program && <TabelRute daftarStatus={daftarStatus} daftarRute={daftarRute} tautan />}
            </div>
        </LayoutAdmin>
    );
}
