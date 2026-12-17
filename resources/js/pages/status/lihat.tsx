import { Head, usePage } from '@inertiajs/react';
import { Check, CircleCheck, CircleX, Clock, Copy, MessageCircle } from 'lucide-react';
import { useRef, useState } from 'react';

import { Alert } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import LayoutPublik from '@/layouts/layout-publik';

type Props = {
    kode: string;
    status: { nilai: 'menunggu' | 'diterima' | 'ditolak'; label: string };
    alasanPenolakan: string | null;
    rute: string;
    /** Tersamar; null kalau pendaftaran tidak punya email. */
    email: string | null;
    penumpang: { nama: string; usia: number; balita: boolean }[];
    bis: { nomor: string | null } | null;
    grupWhatsapp: { link: string | null } | null;
    diarsipkan: boolean;
    qr: string | null;
    bisaDikirimUlang: boolean;
};

const TAMPILAN_STATUS = {
    menunggu: { variant: 'peringatan', Ikon: Clock },
    diterima: { variant: 'berhasil', Ikon: CircleCheck },
    ditolak: { variant: 'bahaya', Ikon: CircleX },
} as const;

function Kode({ kode }: { kode: string }) {
    const teks = useRef<HTMLParagraphElement>(null);
    const [hasil, setHasil] = useState<'tersalin' | 'gagal' | null>(null);
    const tersalin = hasil === 'tersalin';

    async function salin() {
        try {
            await navigator.clipboard.writeText(kode);
        } catch {
            // Tanpa HTTPS tidak ada navigator.clipboard: pilih teksnya lalu salin cara lama.
            window.getSelection()?.selectAllChildren(teks.current!);
            if (!document.execCommand('copy')) return setHasil('gagal');
        }
        setHasil('tersalin');
    }

    return (
        <Card>
            <CardContent className="space-y-3 text-center">
                <p className="text-muted-foreground text-sm">Kode pendaftaran</p>
                <p ref={teks} className="font-mono text-3xl font-bold tracking-widest break-all sm:text-4xl">
                    {kode}
                </p>
                <Button type="button" variant="outline" onClick={salin}>
                    {tersalin ? <Check aria-hidden /> : <Copy aria-hidden />}
                    {tersalin ? 'Tersalin' : 'Salin kode'}
                </Button>
                {/* Keberhasilan sudah terlihat di tombol, jadi hanya kegagalan yang ditulis di layar. */}
                <p aria-live="polite" className={hasil === 'gagal' ? 'font-semibold' : 'sr-only'}>
                    {tersalin && 'Kode pendaftaran tersalin.'}
                    {hasil === 'gagal' && 'Kode tidak bisa disalin otomatis. Salin atau catat kode di atas.'}
                </p>
                <p className="text-muted-foreground text-sm">Simpan kode ini. Hanya dengan kode ini Anda bisa membuka halaman status.</p>
            </CardContent>
        </Card>
    );
}

export default function LihatStatus({ kode, status, alasanPenolakan, rute, email, penumpang, bis, grupWhatsapp, diarsipkan, qr, bisaDikirimUlang }: Props) {
    const { errors } = usePage().props;
    const { variant, Ikon } = TAMPILAN_STATUS[status.nilai];
    const galat = errors?.pendaftaran ?? errors?.formulir;

    return (
        <LayoutPublik>
            <Head title="Status pendaftaran" />

            <div className="space-y-5">
                <a href="/" className="text-primary inline-flex min-h-11 items-center underline">
                    ← Beranda
                </a>
                <h1 className="text-2xl font-bold">Status pendaftaran</h1>

                {galat && (
                    <Alert variant="bahaya" role="alert">
                        <CircleX aria-hidden />
                        <p className="font-semibold">{galat}</p>
                    </Alert>
                )}

                <Kode kode={kode} />

                <Alert variant={variant}>
                    <Ikon aria-hidden />
                    <div>
                        <p className="text-lg font-bold">
                            <span className="sr-only">Status: </span>
                            {status.label}
                        </p>
                        {alasanPenolakan && <p>Alasan penolakan: {alasanPenolakan}</p>}
                    </div>
                </Alert>

                {bisaDikirimUlang && (
                    <Button asChild variant="aksi" className="w-full sm:w-auto">
                        <a href={`/status/${kode}/kirim-ulang`}>Perbaiki dan kirim ulang</a>
                    </Button>
                )}

                {bis && (
                    <Card>
                        <CardContent className="space-y-4 text-center">
                            <div>
                                <h2 className="text-muted-foreground text-sm">Nomor bis</h2>
                                {bis.nomor ? (
                                    <p className="text-4xl font-bold">{bis.nomor}</p>
                                ) : (
                                    <p className="font-semibold">
                                        {diarsipkan ? '—' : 'Nomor bis akan diumumkan setelah pembagian bis selesai.'}
                                    </p>
                                )}
                            </div>
                            {qr && (
                                <div className="space-y-2">
                                    <img
                                        src={`data:image/svg+xml,${encodeURIComponent(qr)}`}
                                        alt={`QR kode pendaftaran ${kode}`}
                                        className="mx-auto aspect-square w-full max-w-72"
                                    />
                                    <p>Tunjukkan QR ini kepada petugas saat check-in.</p>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                )}

                {grupWhatsapp && (
                    <Card>
                        <CardContent className="space-y-3">
                            <h2 className="font-semibold">Grup WhatsApp</h2>
                            {grupWhatsapp.link ? (
                                <>
                                    <p>Gabung grup WhatsApp rute {rute} untuk info keberangkatan.</p>
                                    <Button asChild variant="aksi" className="w-full sm:w-auto">
                                        <a href={grupWhatsapp.link} target="_blank" rel="noopener noreferrer">
                                            <MessageCircle aria-hidden />
                                            Gabung grup WhatsApp
                                        </a>
                                    </Button>
                                </>
                            ) : (
                                <p>Link grup WhatsApp rute {rute} akan dibagikan di halaman ini. Silakan cek kembali nanti.</p>
                            )}
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardContent className="space-y-4">
                        <div>
                            <h2 className="text-muted-foreground text-sm">Rute</h2>
                            <p className="text-lg font-semibold">Palangkaraya → {rute}</p>
                        </div>
                        <div>
                            <h2 className="text-muted-foreground text-sm">Penumpang</h2>
                            <ol className="divide-y">
                                {penumpang.map((p, i) => (
                                    <li key={i} className="py-2">
                                        <p className="font-semibold">{p.nama}</p>
                                        <p className="text-muted-foreground text-sm">
                                            {p.usia} tahun{p.balita && ' (balita, tidak memakai kursi)'}
                                        </p>
                                    </li>
                                ))}
                            </ol>
                        </div>
                        {email && (
                            <div>
                                <h2 className="text-muted-foreground text-sm">Email</h2>
                                <p className="font-semibold break-words">{email}</p>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </LayoutPublik>
    );
}
