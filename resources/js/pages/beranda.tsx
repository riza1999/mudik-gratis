import { Head } from '@inertiajs/react';
import { CalendarClock, CircleCheck, CircleX, Search } from 'lucide-react';

import { Alert } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import LayoutPublik from '@/layouts/layout-publik';

type Program = {
    nama: string;
    status: 'belum_dibuka' | 'buka' | 'ditutup';
    bukaPada: string;
    tutupPada: string;
    tanggalBerangkat: string;
};

type Rute = { nama: string; sisaKuota: number; orangMenunggu: number };

function StatusJadwal({ program }: { program: Program }) {
    switch (program.status) {
        case 'belum_dibuka':
            return (
                <Alert variant="peringatan">
                    <CalendarClock aria-hidden />
                    <p className="font-semibold">Pendaftaran belum dibuka. Dibuka {program.bukaPada} WIB.</p>
                </Alert>
            );
        case 'buka':
            return (
                <Alert variant="berhasil">
                    <CircleCheck aria-hidden />
                    <p className="font-semibold">Pendaftaran dibuka sampai {program.tutupPada} WIB.</p>
                </Alert>
            );
        case 'ditutup':
            return (
                <Alert variant="bahaya">
                    <CircleX aria-hidden />
                    <p className="font-semibold">Pendaftaran sudah ditutup.</p>
                </Alert>
            );
    }
}

export default function Beranda({ program, rute }: { program: Program | null; rute: Rute[] }) {
    return (
        <LayoutPublik>
            <Head title="Mudik Gratis" />

            <div className="space-y-5">
                <h1 className="text-2xl font-bold text-balance sm:text-3xl">{program?.nama ?? 'Mudik Gratis dari Palangkaraya'}</h1>

                {program ? <StatusJadwal program={program} /> : <p>Belum ada program mudik gratis yang dibuka. Silakan cek lagi nanti.</p>}

                <div className="flex flex-col gap-3 sm:flex-row">
                    {program?.status === 'buka' && (
                        <Button asChild variant="aksi">
                            <a href="/daftar">Daftar sekarang</a>
                        </Button>
                    )}
                    <Button asChild variant="outline">
                        <a href="/status">
                            <Search aria-hidden />
                            Cek status pendaftaran
                        </a>
                    </Button>
                </div>

                {program && (
                    <>
                        <Card>
                            <CardContent>
                                <dl className="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <dt className="text-muted-foreground text-sm">Tanggal keberangkatan</dt>
                                        <dd className="text-lg font-semibold">{program.tanggalBerangkat}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-muted-foreground text-sm">Jadwal pendaftaran</dt>
                                        <dd className="font-semibold">
                                            {program.bukaPada} – {program.tutupPada} WIB
                                        </dd>
                                    </div>
                                </dl>
                            </CardContent>
                        </Card>

                        <section aria-labelledby="judul-kuota">
                            <h2 id="judul-kuota" className="mb-3 text-xl font-bold">
                                Sisa kuota per rute
                            </h2>
                            <Card>
                                <ul className="divide-y">
                                    {rute.map((r) => (
                                        <li key={r.nama} className="flex items-center justify-between gap-4 px-5 py-3">
                                            <div>
                                                <p className="font-semibold">
                                                    <span className="text-muted-foreground block text-sm font-normal">Palangkaraya →</span>
                                                    {r.nama}
                                                </p>
                                            </div>
                                            <p className="text-right tabular-nums">
                                                {r.sisaKuota > 0 ? (
                                                    <>
                                                        <span className="text-2xl font-bold">{r.sisaKuota}</span> kursi kosong
                                                    </>
                                                ) : (
                                                    <span className="bg-bahaya text-bahaya-foreground inline-block rounded-md px-2 py-0.5 font-bold">
                                                        Penuh
                                                    </span>
                                                )}
                                                {r.orangMenunggu > 0 && (
                                                    <span className="text-muted-foreground block text-sm">
                                                        {r.orangMenunggu} orang menunggu verifikasi
                                                    </span>
                                                )}
                                            </p>
                                        </li>
                                    ))}
                                </ul>
                            </Card>
                        </section>
                    </>
                )}
            </div>
        </LayoutPublik>
    );
}
