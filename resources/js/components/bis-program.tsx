import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { Galat, Isian } from '@/components/isian';
import { Konfirmasi } from '@/components/konfirmasi';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useBersihkanGalat } from '@/lib/use-bersihkan-galat';

type Bis = { id: number; nomor: string; kapasitas: number };
export type Rute = { id: number; nama: string; kuota: number; bis: Bis[] };

const BARIS = 'grid items-start gap-2 sm:grid-cols-[1fr_8rem_auto_auto]';
// Tombol sejajar dengan isian, di bawah baris label.
const TOMBOL = 'sm:mt-7';

function BarisBis({ bis, kapasitasMaks }: { bis: Bis; kapasitasMaks: number }) {
    const { data, setData, put, processing, errors, clearErrors } = useForm({ nomor: bis.nomor, kapasitas: String(bis.kapasitas) });
    const hapus = useForm<{ bis?: string }>({});
    useBersihkanGalat({ clearErrors: () => clearErrors() }, hapus);

    function simpan(e: FormEvent) {
        e.preventDefault();
        put(`/admin/bis/${bis.id}`, { preserveScroll: 'errors' });
    }

    return (
        <li className="space-y-1 py-3">
            <form onSubmit={simpan} className={BARIS}>
                <Isian id={`nomor-${bis.id}`} label="Nomor bis" value={data.nomor} galat={errors.nomor} onChange={(v) => setData('nomor', v)} required maxLength={20} />
                <Isian
                    id={`kapasitas-${bis.id}`}
                    label="Kapasitas"
                    type="number"
                    inputMode="numeric"
                    min={1}
                    max={kapasitasMaks}
                    value={data.kapasitas}
                    galat={errors.kapasitas}
                    onChange={(v) => setData('kapasitas', v)}
                    required
                />
                <Button type="submit" variant="outline" disabled={processing} className={TOMBOL}>
                    {processing ? 'Menyimpan…' : 'Simpan'}
                </Button>
                <Konfirmasi
                    pemicu="Hapus"
                    judul={`Hapus bis ${bis.nomor}?`}
                    akibat={`Kuota rute berkurang ${bis.kapasitas} kursi, dan pendaftaran yang ditempatkan di bis ini jadi belum punya bis sampai dipindahkan atau pembagian dibuat ulang. Ditolak kalau sisa kuota tidak cukup atau pembagian rute sudah diumumkan.`}
                    lanjut="Hapus bis"
                    disabled={hapus.processing}
                    onLanjut={() => hapus.delete(`/admin/bis/${bis.id}`, { preserveScroll: 'errors' })}
                    className={TOMBOL}
                />
            </form>
            <Galat pesan={hapus.errors.bis} />
        </li>
    );
}

function TambahBis({ programId, rute, kapasitasMaks }: { programId: number; rute: Rute; kapasitasMaks: number }) {
    const { data, setData, post, processing, errors, reset, clearErrors } = useForm({ rute_id: rute.id, nomor: '', kapasitas: '' });

    useBersihkanGalat({ clearErrors: () => clearErrors() });

    function kirim(e: FormEvent) {
        e.preventDefault();
        post(`/admin/program/${programId}/bis`, { preserveScroll: 'errors', onSuccess: () => reset() });
    }

    return (
        <form onSubmit={kirim} aria-label={`Tambah bis di rute ${rute.nama}`} className={`${BARIS} border-t pt-3`}>
            <Isian id={`nomor-baru-${rute.id}`} label="Nomor bis baru" value={data.nomor} galat={errors.nomor} onChange={(v) => setData('nomor', v)} required maxLength={20} />
            <Isian
                id={`kapasitas-baru-${rute.id}`}
                label="Kapasitas"
                type="number"
                inputMode="numeric"
                min={1}
                max={kapasitasMaks}
                value={data.kapasitas}
                galat={errors.kapasitas}
                onChange={(v) => setData('kapasitas', v)}
                required
            />
            <Button type="submit" disabled={processing} className={`${TOMBOL} sm:col-span-2`}>
                {processing ? 'Menambah…' : 'Tambah bis'}
            </Button>
        </form>
    );
}

/** Bis dan kuota satu program, per rute. */
export default function BisProgram({ programId, daftarRute, kapasitasMaks }: { programId: number; daftarRute: Rute[]; kapasitasMaks: number }) {
    return (
        <section aria-labelledby="judul-bis" className="space-y-4">
            <h2 id="judul-bis" className="text-xl font-bold">
                Bis dan kuota per rute
            </h2>

            {daftarRute.map((rute) => (
                <Card key={rute.id}>
                    <CardContent>
                        <h3 className="text-lg font-bold">
                            Palangkaraya → {rute.nama} <span className="text-muted-foreground text-base font-normal">(kuota {rute.kuota} kursi)</span>
                        </h3>
                        {rute.bis.length === 0 ? (
                            <p className="py-3">Belum ada bis.</p>
                        ) : (
                            <ul className="divide-y">
                                {rute.bis.map((bis) => (
                                    <BarisBis key={bis.id} bis={bis} kapasitasMaks={kapasitasMaks} />
                                ))}
                            </ul>
                        )}
                        {/* key: isian dimuat ulang saat pindah program */}
                        <TambahBis key={programId} programId={programId} rute={rute} kapasitasMaks={kapasitasMaks} />
                    </CardContent>
                </Card>
            ))}
        </section>
    );
}
