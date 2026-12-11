import { useForm, usePage } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';

import { Galat, Isian } from '@/components/isian';
import { Konfirmasi } from '@/components/konfirmasi';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useBersihkanGalat } from '@/lib/use-bersihkan-galat';

type Bis = { id: number; nomor: string; kapasitas: number };
export type Rute = { id: number; nama: string; kuota: number; grupWhatsapp: string | null; ditutup: boolean; bis: Bis[] };
export type RuteLain = { id: number; nama: string };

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

/** Link undangan grup WhatsApp rute ini; tampil di halaman status pendaftaran diterima. Kosongkan untuk menghapus. */
function GrupWhatsapp({ programId, rute }: { programId: number; rute: Rute }) {
    const { data, setData, put, processing, errors, clearErrors } = useForm({ link: rute.grupWhatsapp ?? '' });
    useBersihkanGalat({ clearErrors: () => clearErrors() });

    function simpan(e: FormEvent) {
        e.preventDefault();
        put(`/admin/program/${programId}/rute/${rute.id}/grup-whatsapp`, { preserveScroll: true });
    }

    return (
        <form onSubmit={simpan} aria-label={`Grup WhatsApp rute ${rute.nama}`} className="mt-3 grid items-start gap-2 border-t pt-3 sm:grid-cols-[1fr_auto]">
            <div className="space-y-1">
                <Isian
                    id={`grup-${rute.id}`}
                    label="Link grup WhatsApp"
                    type="url"
                    inputMode="url"
                    placeholder="https://chat.whatsapp.com/..."
                    value={data.link}
                    galat={errors.link}
                    onChange={(v) => setData('link', v)}
                    maxLength={255}
                />
                {!rute.grupWhatsapp && <p className="text-peringatan-foreground text-sm font-semibold">Grup WhatsApp belum diisi.</p>}
            </div>
            <Button type="submit" variant="outline" disabled={processing} className={TOMBOL}>
                {processing ? 'Menyimpan…' : 'Simpan link'}
            </Button>
        </form>
    );
}

/** Tutup atau buka kembali pendaftaran rute ini, terpisah dari jadwal pendaftaran program. */
function TutupRute({ programId, rute }: { programId: number; rute: Rute }) {
    const { post, processing } = useForm({});
    const kirim = (aksi: 'tutup' | 'buka-kembali') => post(`/admin/program/${programId}/rute/${rute.id}/${aksi}`, { preserveScroll: true });

    return (
        <div className="mt-3 flex flex-wrap items-center justify-between gap-2 border-t pt-3">
            <p>
                Pendaftaran rute: <strong>{rute.ditutup ? 'ditutup' : 'tidak ditutup'}</strong>
            </p>
            {rute.ditutup ? (
                <Button type="button" variant="outline" disabled={processing} onClick={() => kirim('buka-kembali')}>
                    Buka kembali rute {rute.nama}
                </Button>
            ) : (
                <Konfirmasi
                    pemicu={`Tutup rute ${rute.nama}`}
                    judul={`Tutup pendaftaran rute ${rute.nama}?`}
                    akibat="Pendaftar tidak bisa mengirim atau mengirim ulang ke rute ini. Pendaftaran yang menunggu tetap diverifikasi. Bisa dibuka lagi kapan saja selama program belum diarsipkan."
                    lanjut="Tutup rute"
                    disabled={processing}
                    onLanjut={() => kirim('tutup')}
                />
            )}
        </div>
    );
}

type Props = { programId: number; daftarRute: Rute[]; ruteLain: RuteLain[]; kapasitasMaks: number };

/** Rute yang dilayani satu program, beserta bis dan kuotanya. */
export default function BisProgram({ programId, daftarRute, ruteLain, kapasitasMaks }: Props) {
    // Galat `rute` tampil di dekat tombol yang ditekan.
    const aksi = useForm<{ rute_id?: number; rute?: string }>({});
    const [ditekan, setDitekan] = useState<number>();
    useBersihkanGalat(aksi);
    const url = `/admin/program/${programId}/rute`;
    // Tambah bis di rute yang baru saja dikeluarkan: kartunya sudah hilang, jadi galatnya tampil di sini.
    const { errors } = usePage().props;

    function tambah(id: number) {
        setDitekan(id);
        aksi.transform(() => ({ rute_id: id }));
        aksi.post(url, { preserveScroll: true });
    }

    function keluarkan(id: number) {
        setDitekan(id);
        aksi.delete(`${url}/${id}`, { preserveScroll: true });
    }

    return (
        <section aria-labelledby="judul-bis" className="space-y-4">
            <h2 id="judul-bis" className="text-xl font-bold">
                Rute, bis, dan kuota
            </h2>
            <Galat pesan={errors.rute_id} />

            {daftarRute.length === 0 && <p>Belum ada rute dipilih. Program butuh minimal satu rute untuk diaktifkan.</p>}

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
                        <GrupWhatsapp key={`grup-${programId}`} programId={programId} rute={rute} />
                        <TutupRute programId={programId} rute={rute} />
                        <div className="mt-3 space-y-1 border-t pt-3">
                            <Konfirmasi
                                pemicu={`Keluarkan rute ${rute.nama}`}
                                judul={`Keluarkan rute ${rute.nama} dari program ini?`}
                                akibat="Semua bis rute ini di program ini, beserta draf pembagiannya, ikut dihapus. Di program aktif ditolak kalau sudah ada pendaftaran di rute ini atau pembagiannya sudah diumumkan."
                                lanjut="Keluarkan rute"
                                disabled={aksi.processing}
                                onLanjut={() => keluarkan(rute.id)}
                            />
                            {ditekan === rute.id && <Galat pesan={aksi.errors.rute} />}
                        </div>
                    </CardContent>
                </Card>
            ))}

            {ruteLain.length > 0 && (
                <Card>
                    <CardContent className="space-y-3">
                        <h3 className="text-lg font-bold">Rute yang belum dilayani</h3>
                        <div className="flex flex-wrap gap-2">
                            {ruteLain.map((rute) => (
                                <Button key={rute.id} type="button" variant="outline" disabled={aksi.processing} onClick={() => tambah(rute.id)}>
                                    Layani rute {rute.nama}
                                </Button>
                            ))}
                        </div>
                    </CardContent>
                </Card>
            )}
        </section>
    );
}
