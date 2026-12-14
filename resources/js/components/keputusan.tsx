import { useForm } from '@inertiajs/react';
import { Check, X } from 'lucide-react';
import type { FormEvent } from 'react';

import { Galat, ISIAN, LABEL } from '@/components/isian';
import { Konfirmasi } from '@/components/konfirmasi';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';

/** `url` adalah detail pendaftaran di halaman peran yang sedang memutuskan. */
export function KoreksiUsia({ url, penumpang }: { url: string; penumpang: { id: number; nama: string; usia: number } }) {
    // Formulir sendiri per penumpang, supaya galat muncul di isian yang dikirim.
    const { data, setData, post, processing, errors, recentlySuccessful } = useForm({ usia: String(penumpang.usia) });
    const id = `usia-${penumpang.id}`;

    function kirim(e: FormEvent) {
        e.preventDefault();
        post(`${url}/penumpang/${penumpang.id}/usia`, { preserveScroll: true });
    }

    return (
        <form onSubmit={kirim} noValidate className="space-y-1">
            <div className="flex flex-wrap items-center gap-2">
                <Label htmlFor={id} className="text-sm font-normal">
                    Usia <span className="sr-only">{penumpang.nama}</span>
                </Label>
                <Input
                    id={id}
                    type="number"
                    inputMode="numeric"
                    min={0}
                    max={120}
                    value={data.usia}
                    onChange={(e) => setData('usia', e.target.value)}
                    aria-invalid={!!errors.usia}
                    aria-describedby={errors.usia ? `galat-${id}` : undefined}
                    className={`${ISIAN} w-24`}
                />
                <Button type="submit" variant="outline" disabled={processing}>
                    {processing ? 'Menyimpan…' : 'Koreksi usia'}
                </Button>
                {/* Pesan halaman ada di atas; ini yang terlihat di dekat isiannya. */}
                <span role="status" className="text-berhasil-foreground font-semibold">
                    {recentlySuccessful && 'Tersimpan'}
                </span>
            </div>
            <Galat id={`galat-${id}`} pesan={errors.usia} />
        </form>
    );
}

/** `versi`: data yang sedang dilihat; keputusan ditolak kalau pendaftaran sudah dikirim ulang. */
export function Keputusan({ url, versi, pilihanAlasan }: { url: string; versi: string; pilihanAlasan: { nilai: string; label: string }[] }) {
    const terima = useForm({});
    const tolak = useForm({ alasan: '', catatan: '' });
    const sibuk = terima.processing || tolak.processing;

    function kirimTerima(e: FormEvent) {
        e.preventDefault();
        terima.transform(() => ({ versi }));
        // Tanpa preserveScroll: galatnya tampil di atas halaman.
        terima.post(`${url}/terima`);
    }

    function kirimTolak(e: FormEvent) {
        e.preventDefault();
        tolak.transform((data) => ({ ...data, versi }));
        // Galat isian: tetap di tempat. Hasil keputusan dan galat pendaftaran tampil di atas halaman.
        tolak.post(`${url}/tolak`, { preserveScroll: (page) => Boolean(page.props.errors.alasan || page.props.errors.catatan) });
    }

    return (
        <>
            <Card>
                <CardContent className="space-y-3">
                    <h2 className="text-lg font-bold">Terima</h2>
                    <form onSubmit={kirimTerima}>
                        <Button type="submit" variant="aksi" disabled={sibuk} className="w-full">
                            <Check aria-hidden />
                            {terima.processing ? 'Menyimpan…' : 'Terima pendaftaran'}
                        </Button>
                    </form>
                </CardContent>
            </Card>

            <Card className="border-bahaya-foreground/40">
                <CardContent>
                    <h2 className="mb-3 text-lg font-bold">Tolak</h2>
                    <form onSubmit={kirimTolak} noValidate className="space-y-3">
                        <div className="space-y-1">
                            <Label htmlFor="alasan" className={LABEL}>
                                Alasan penolakan
                            </Label>
                            <NativeSelect
                                id="alasan"
                                value={tolak.data.alasan}
                                onChange={(e) => tolak.setData('alasan', e.target.value)}
                                aria-invalid={!!tolak.errors.alasan}
                                aria-describedby={tolak.errors.alasan ? 'galat-alasan' : undefined}
                                className={ISIAN}
                            >
                                <option value="">Pilih alasan</option>
                                {pilihanAlasan.map((alasan) => (
                                    <option key={alasan.nilai} value={alasan.nilai}>
                                        {alasan.label}
                                    </option>
                                ))}
                            </NativeSelect>
                            <Galat id="galat-alasan" pesan={tolak.errors.alasan} />
                        </div>
                        <div className="space-y-1">
                            <Label htmlFor="catatan" className={LABEL}>
                                Keterangan untuk pendaftar <span className="font-normal">(wajib kalau memilih Lainnya)</span>
                            </Label>
                            <Textarea
                                id="catatan"
                                rows={3}
                                maxLength={500}
                                value={tolak.data.catatan}
                                onChange={(e) => tolak.setData('catatan', e.target.value)}
                                aria-invalid={!!tolak.errors.catatan}
                                aria-describedby={tolak.errors.catatan ? 'galat-catatan' : undefined}
                                className={`${ISIAN} min-h-24`}
                            />
                            <Galat id="galat-catatan" pesan={tolak.errors.catatan} />
                        </div>
                        <Button type="submit" disabled={sibuk} className="bg-bahaya-foreground hover:bg-bahaya-foreground/90 w-full text-white">
                            <X aria-hidden />
                            {tolak.processing ? 'Menyimpan…' : 'Tolak pendaftaran'}
                        </Button>
                    </form>
                </CardContent>
            </Card>
        </>
    );
}

/** Khusus admin, untuk pendaftaran diterima. Tidak bisa dipulihkan, jadi selalu dikonfirmasi. */
export function CabutPenerimaan({ url, pilihanAlasan }: { url: string; pilihanAlasan: { nilai: string; label: string }[] }) {
    const { data, setData, post, processing, errors } = useForm({ alasan: '', catatan: '' });

    function cabut() {
        // Galat isian: tetap di tempat. Hasil dan galat pendaftaran tampil di atas halaman.
        post(`${url}/cabut`, { preserveScroll: (page) => Boolean(page.props.errors.alasan || page.props.errors.catatan) });
    }

    return (
        <Card className="border-bahaya-foreground/40">
            <CardContent className="space-y-3">
                <h2 className="text-lg font-bold">Cabut penerimaan</h2>
                <div className="space-y-1">
                    <Label htmlFor="alasan-cabut" className={LABEL}>
                        Alasan pencabutan
                    </Label>
                    <NativeSelect
                        id="alasan-cabut"
                        value={data.alasan}
                        onChange={(e) => setData('alasan', e.target.value)}
                        aria-invalid={!!errors.alasan}
                        aria-describedby={errors.alasan ? 'galat-alasan-cabut' : undefined}
                        className={ISIAN}
                    >
                        <option value="">Pilih alasan</option>
                        {pilihanAlasan.map((alasan) => (
                            <option key={alasan.nilai} value={alasan.nilai}>
                                {alasan.label}
                            </option>
                        ))}
                    </NativeSelect>
                    <Galat id="galat-alasan-cabut" pesan={errors.alasan} />
                </div>
                <div className="space-y-1">
                    <Label htmlFor="catatan-cabut" className={LABEL}>
                        Keterangan untuk pendaftar <span className="font-normal">(wajib kalau memilih Lainnya)</span>
                    </Label>
                    <Textarea
                        id="catatan-cabut"
                        rows={3}
                        maxLength={500}
                        value={data.catatan}
                        onChange={(e) => setData('catatan', e.target.value)}
                        aria-invalid={!!errors.catatan}
                        aria-describedby={errors.catatan ? 'galat-catatan-cabut' : undefined}
                        className={`${ISIAN} min-h-24`}
                    />
                    <Galat id="galat-catatan-cabut" pesan={errors.catatan} />
                </div>
                <Konfirmasi
                    pemicu={processing ? 'Menyimpan…' : 'Cabut penerimaan'}
                    judul="Cabut penerimaan pendaftaran ini?"
                    akibat="Status menjadi Ditolak, kursinya kembali ke kuota, dan keluarga ini keluar dari bisnya. Penerimaan tidak bisa dipulihkan."
                    lanjut="Cabut penerimaan"
                    onLanjut={cabut}
                    disabled={processing}
                    className="w-full"
                />
            </CardContent>
        </Card>
    );
}
