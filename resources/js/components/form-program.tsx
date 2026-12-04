import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { Isian } from '@/components/isian';
import { Button } from '@/components/ui/button';
import { useBersihkanGalat } from '@/lib/use-bersihkan-galat';

export type IsiProgram = { nama: string; buka_pada: string; tutup_pada: string; tanggal_berangkat: string };

/** Tanpa `program`: membuat program baru. */
export default function FormProgram({ program }: { program?: IsiProgram & { id: number } }) {
    const { data, setData, post, put, processing, errors, clearErrors } = useForm<IsiProgram>({
        nama: program?.nama ?? '',
        buka_pada: program?.buka_pada ?? '',
        tutup_pada: program?.tutup_pada ?? '',
        tanggal_berangkat: program?.tanggal_berangkat ?? '',
    });
    useBersihkanGalat({ clearErrors: () => clearErrors() });
    const isian = (kolom: keyof IsiProgram) => ({
        id: kolom,
        value: data[kolom],
        galat: errors[kolom],
        onChange: (nilai: string) => setData(kolom, nilai),
        required: true,
    });

    function kirim(e: FormEvent) {
        e.preventDefault();
        // Galat: tetap di tempat. Berhasil: kembali ke atas, tempat pesannya.
        const opsi = { preserveScroll: 'errors' as const };
        if (program) {
            put(`/admin/program/${program.id}`, opsi);
        } else {
            post('/admin/program', opsi);
        }
    }

    return (
        <form onSubmit={kirim} className="space-y-3">
            <Isian {...isian('nama')} label="Nama program" maxLength={150} />
            <Isian {...isian('buka_pada')} label="Jadwal buka (WIB)" type="datetime-local" />
            <Isian {...isian('tutup_pada')} label="Jadwal tutup (WIB)" type="datetime-local" />
            <Isian {...isian('tanggal_berangkat')} label="Tanggal keberangkatan" type="date" />
            <Button type="submit" variant="aksi" disabled={processing}>
                {processing ? 'Menyimpan…' : program ? 'Simpan perubahan' : 'Buat program'}
            </Button>
        </form>
    );
}
