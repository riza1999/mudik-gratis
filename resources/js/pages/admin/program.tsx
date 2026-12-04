import { Head, Link, useForm } from '@inertiajs/react';

import BisProgram, { type Rute, type RuteLain } from '@/components/bis-program';
import FormProgram, { type IsiProgram } from '@/components/form-program';
import { Galat } from '@/components/isian';
import { Konfirmasi } from '@/components/konfirmasi';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import LayoutAdmin from '@/layouts/layout-admin';
import { useBersihkanGalat } from '@/lib/use-bersihkan-galat';

type Props = {
    program: IsiProgram & { id: number; status: 'disiapkan' | 'aktif'; jadwal: string; ditutupManual: boolean };
    bisaAktifkan: boolean;
    bisaTutup: boolean;
    bisaBukaKembali: boolean;
    bisaArsip: boolean;
    daftarRute: Rute[];
    ruteLain: RuteLain[];
    kapasitasMaks: number;
};

export default function Program({ program, bisaAktifkan, bisaTutup, bisaBukaKembali, bisaArsip, daftarRute, ruteLain, kapasitasMaks }: Props) {
    // Formulir tanpa isian; galatnya berkunci `program` dan tampil di kartu yang tombolnya ditekan.
    const aksi = useForm<{ program?: string }>({});
    // Hapus (disiapkan) atau arsipkan (aktif).
    const bahaya = useForm<{ program?: string }>({});
    useBersihkanGalat(aksi, bahaya);
    const url = `/admin/program/${program.id}`;
    const disiapkan = program.status === 'disiapkan';
    const jalankan = (akhiran: string) => aksi.post(url + akhiran, { preserveScroll: 'errors' });

    return (
        <LayoutAdmin bagian="/admin/program">
            <Head title={program.nama} />

            <div className="max-w-3xl space-y-4">
                <Link href="/admin/program" className="text-primary inline-flex min-h-11 items-center underline">
                    ← Daftar program
                </Link>
                <h1 className="text-2xl font-bold">{program.nama}</h1>

                <Card>
                    <CardContent className="space-y-3">
                        <p>
                            Status: <strong>{program.status}</strong>
                        </p>
                        {disiapkan ? (
                            <>
                                <p className="text-sm">Belum terlihat publik. Setelah diaktifkan, program tidak bisa kembali ke disiapkan.</p>
                                {bisaAktifkan ? (
                                    <Konfirmasi
                                        pemicu="Aktifkan program"
                                        judul="Aktifkan program ini?"
                                        akibat="Program tampil di beranda dan pendaftaran mengikuti jadwalnya. Tidak bisa kembali ke disiapkan atau dihapus."
                                        lanjut="Aktifkan"
                                        disabled={aksi.processing}
                                        onLanjut={() => jalankan('/aktifkan')}
                                    />
                                ) : (
                                    <p className="text-sm">Belum bisa diaktifkan: masih ada program aktif lain, atau jadwal tutup sudah lewat.</p>
                                )}
                            </>
                        ) : (
                            <p>
                                Jadwal pendaftaran:{' '}
                                <strong>
                                    {program.jadwal}
                                    {program.ditutupManual && ' (tutup manual)'}
                                </strong>
                            </p>
                        )}
                        {!disiapkan && program.ditutupManual && !bisaBukaKembali && <p className="text-sm">Pendaftaran tidak bisa dibuka lagi: sudah ada pembagian yang diumumkan.</p>}
                        {bisaBukaKembali && (
                            <Button type="button" variant="outline" disabled={aksi.processing} onClick={() => jalankan('/buka-kembali')}>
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
                                onLanjut={() => jalankan('/tutup')}
                            />
                        )}
                        <Galat pesan={aksi.errors.program} />
                    </CardContent>
                </Card>

                <Card>
                    <CardContent>
                        {/* key: isian dimuat ulang saat pindah program */}
                        <FormProgram key={program.id} program={program} />
                    </CardContent>
                </Card>

                <BisProgram programId={program.id} daftarRute={daftarRute} ruteLain={ruteLain} kapasitasMaks={kapasitasMaks} />

                {disiapkan && (
                    <Card className="border-bahaya-foreground/40">
                        <CardContent className="space-y-3">
                            <h2 className="text-lg font-bold">Hapus program</h2>
                            <Konfirmasi
                                pemicu="Hapus program"
                                judul="Hapus program ini?"
                                akibat="Program disiapkan ini beserta pilihan rute dan bisnya dihapus permanen."
                                lanjut="Hapus"
                                disabled={bahaya.processing}
                                onLanjut={() => bahaya.delete(url, { preserveScroll: 'errors' })}
                            />
                            <Galat pesan={bahaya.errors.program} />
                        </CardContent>
                    </Card>
                )}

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
                                disabled={bahaya.processing}
                                onLanjut={() => bahaya.post(`${url}/arsip`, { preserveScroll: 'errors' })}
                            />
                            <Galat pesan={bahaya.errors.program} />
                        </CardContent>
                    </Card>
                )}
            </div>
        </LayoutAdmin>
    );
}
