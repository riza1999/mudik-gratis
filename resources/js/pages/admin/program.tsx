import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { Galat, Isian } from '@/components/isian';
import { Konfirmasi } from '@/components/konfirmasi';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import LayoutAdmin from '@/layouts/layout-admin';
import { useBersihkanGalat } from '@/lib/use-bersihkan-galat';

type Isi = { nama: string; buka_pada: string; tutup_pada: string; tanggal_berangkat: string };
type Props = {
    program: (Isi & { jadwal: string; ditutupManual: boolean }) | null;
    bisaTutup: boolean;
    bisaBukaKembali: boolean;
    bisaArsip: boolean;
};

function FormProgram({ program }: Pick<Props, 'program'>) {
    const { data, setData, post, put, processing, errors, clearErrors } = useForm<Isi>({
        nama: program?.nama ?? '',
        buka_pada: program?.buka_pada ?? '',
        tutup_pada: program?.tutup_pada ?? '',
        tanggal_berangkat: program?.tanggal_berangkat ?? '',
    });
    useBersihkanGalat({ clearErrors: () => clearErrors() });
    const isian = (kolom: keyof Isi) => ({
        id: kolom,
        value: data[kolom],
        galat: errors[kolom],
        onChange: (nilai: string) => setData(kolom, nilai),
        required: true,
    });

    function kirim(e: FormEvent) {
        e.preventDefault();
        // Galat: tetap di tempat. Berhasil: kembali ke atas, tempat pesannya.
        (program ? put : post)('/admin/program', { preserveScroll: 'errors' });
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

export default function Program({ program, bisaTutup, bisaBukaKembali, bisaArsip }: Props) {
    // Formulir tanpa isian; galatnya berkunci `program` dan tampil di kartu yang tombolnya ditekan.
    const aksi = useForm<{ program?: string }>({});
    const arsip = useForm<{ program?: string }>({});
    useBersihkanGalat(aksi, arsip);
    const jalankan = (url: string) => aksi.post(url, { preserveScroll: 'errors' });

    return (
        <LayoutAdmin>
            <Head title="Program" />

            <div className="max-w-xl space-y-4">
                <h1 className="text-2xl font-bold">{program ? 'Program aktif' : 'Buat program'}</h1>

                {program && (
                    <Card>
                        <CardContent className="space-y-3">
                            <p>
                                Jadwal pendaftaran:{' '}
                                <strong>
                                    {program.jadwal}
                                    {program.ditutupManual && ' (tutup manual)'}
                                </strong>
                            </p>
                            {program.ditutupManual && !bisaBukaKembali && <p className="text-sm">Pendaftaran tidak bisa dibuka lagi: sudah ada pembagian yang diumumkan.</p>}
                            {bisaBukaKembali && (
                                <Button type="button" variant="outline" disabled={aksi.processing} onClick={() => jalankan('/admin/program/buka-kembali')}>
                                    Batalkan tutup manual
                                </Button>
                            )}
                            {bisaTutup && (
                                <Konfirmasi
                                    pemicu="Tutup pendaftaran sekarang"
                                    judul="Tutup pendaftaran sekarang?"
                                    akibat="Pendaftar tidak bisa mengirim atau mengirim ulang formulir. Tutup manual bisa dibatalkan selama belum ada pembagian yang diumumkan."
                                    lanjut="Tutup pendaftaran"
                                    disabled={aksi.processing}
                                    onLanjut={() => jalankan('/admin/program/tutup')}
                                />
                            )}
                            <Galat pesan={aksi.errors.program} />
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardContent>
                        <FormProgram program={program} />
                    </CardContent>
                </Card>

                {bisaArsip && (
                    <Card className="border-bahaya-foreground/40">
                        <CardContent className="space-y-3">
                            <h2 className="text-lg font-bold">Arsipkan program</h2>
                            <p className="text-sm">Setelah diarsipkan, program hanya bisa dibaca dan semua file KK dihapus. Tidak bisa dibatalkan.</p>
                            <Konfirmasi
                                pemicu="Arsipkan program"
                                judul="Arsipkan program ini?"
                                akibat="Semua file KK dihapus permanen, program tidak bisa diubah lagi, serta verifikasi dan check-in berhenti. Halaman status tetap bisa dibuka, tanpa QR. Tidak bisa dibatalkan."
                                lanjut="Arsipkan"
                                disabled={arsip.processing}
                                onLanjut={() => arsip.post('/admin/program/arsip', { preserveScroll: 'errors' })}
                            />
                            <Galat pesan={arsip.errors.program} />
                        </CardContent>
                    </Card>
                )}
            </div>
        </LayoutAdmin>
    );
}
