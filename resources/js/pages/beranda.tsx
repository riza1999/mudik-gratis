import { Head } from '@inertiajs/react';
import { BookOpen, CalendarClock, CircleCheck, CircleX, Search } from 'lucide-react';
import { Fragment } from 'react';

import { Alert } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Item, ItemActions, ItemContent, ItemDescription, ItemGroup, ItemSeparator, ItemTitle } from '@/components/ui/item';
import LayoutPublik from '@/layouts/layout-publik';

type Program = {
    nama: string;
    status: 'belum_dibuka' | 'buka' | 'ditutup';
    bukaPada: string;
    tutupPada: string;
    tanggalBerangkat: string;
};

type Rute = { nama: string; kuota: number; sisaKuota: number; orangMenunggu: number; ditutup: boolean };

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

function Hero({ program }: { program: Program | null }) {
    return (
        <section aria-labelledby="judul-program" className="bg-primary text-primary-foreground relative overflow-hidden **:focus-visible:outline-white">
            {/* Foto pelepasan mudik sebagai latar. Multiply membuat tepi putihnya menyatu dengan warna primer. */}
            <img
                src="/img/pelepasan-mudik.webp"
                alt=""
                className="pointer-events-none absolute inset-0 size-full object-contain opacity-70 mix-blend-multiply"
            />
            <div aria-hidden className="from-primary/90 via-primary/50 pointer-events-none absolute inset-0 bg-linear-to-r to-transparent" />

            {/* Ornamen Dayak: hiasan saja. */}
            <img src="/img/dayak/ukiran.png" alt="" className="pointer-events-none absolute top-0 left-0 w-96 opacity-10 sm:w-[18rem]"/>
            <img src="/img/dayak/talawang.png" alt="" className="pointer-events-none absolute right-0 bottom-0 w-80 opacity-20 sm:w-[18rem]" />

            <div className="relative mx-auto grid max-w-3xl items-end gap-6 px-4 pt-8 md:grid-cols-2 md:pt-10">
                <div className="flex flex-col items-start gap-4 md:self-center md:pb-10">
                    <Badge variant="aksi">Mudik Gratis dari Palangkaraya</Badge>
                    <h1 id="judul-program" className="text-3xl font-bold text-balance sm:text-4xl">
                        {program?.nama ?? 'Mudik Gratis'}
                    </h1>
                    <p className="text-balance">
                        {program ? `Berangkat ${program.tanggalBerangkat}.` : 'Belum ada program mudik gratis yang dibuka. Silakan cek lagi nanti.'}
                    </p>
                    <div className="flex w-full flex-col gap-3 sm:w-auto sm:flex-row">
                        {program?.status === 'buka' && (
                            <Button asChild variant="aksi" size="lg">
                                <a href="/daftar">Daftar sekarang</a>
                            </Button>
                        )}
                        <Button asChild variant="secondary" size="lg">
                            <a href="/status">
                                <Search aria-hidden data-icon="inline-start" />
                                Cek status pendaftaran
                            </a>
                        </Button>
                    </div>
                    <a href="/panduan" className="inline-flex min-h-11 items-center font-semibold underline">
                        <BookOpen aria-hidden className="mr-2 size-5" />
                        Baca panduan pendaftaran
                    </a>
                </div>
                <img
                    src="/img/gubwagub2.png"
                    alt="Gubernur Kalimantan Tengah H. Agustiar Sabran dan Wakil Gubernur H. Edy Pratowo"
                    width={860}
                    height={658}
                    className="mx-auto h-auto w-full max-w-md"
                />
            </div>
        </section>
    );
}

export default function Beranda({ program, rute }: { program: Program | null; rute: Rute[] }) {
    return (
        <LayoutPublik hero={<Hero program={program} />}>
            <Head title="Mudik Gratis" />

            <div className="flex flex-col gap-5">
                {program && (
                    <>
                        <StatusJadwal program={program} />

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

                        <Card>
                            <CardHeader>
                                <CardTitle role="heading" aria-level={2}>
                                    Sisa kuota per rute
                                </CardTitle>
                                <CardDescription>Keberangkatan dari Palangkaraya</CardDescription>
                            </CardHeader>
                            <CardContent className="px-1 py-2">
                                <ItemGroup>
                                    {rute.map((r, i) => (
                                        <Fragment key={r.nama}>
                                            {i > 0 && <ItemSeparator />}
                                            <Item role="listitem" size="sm">
                                                <ItemContent>
                                                    <ItemDescription>Palangkaraya →</ItemDescription>
                                                    <ItemTitle className="text-base font-semibold">{r.nama}</ItemTitle>
                                                </ItemContent>
                                                <ItemActions className="flex-col items-end gap-0 tabular-nums">
                                                    {r.ditutup ? (
                                                        <Badge variant="bahaya">Ditutup</Badge>
                                                    ) : r.sisaKuota > 0 ? (
                                                        <p>
                                                            <span className="text-2xl font-bold">{r.sisaKuota}</span> kursi kosong dari {r.kuota}
                                                        </p>
                                                    ) : (
                                                        <Badge variant="bahaya">Penuh</Badge>
                                                    )}
                                                    {r.orangMenunggu > 0 && (
                                                        <p className="text-muted-foreground">{r.orangMenunggu} orang menunggu verifikasi</p>
                                                    )}
                                                </ItemActions>
                                            </Item>
                                        </Fragment>
                                    ))}
                                </ItemGroup>
                            </CardContent>
                        </Card>
                    </>
                )}
            </div>
        </LayoutPublik>
    );
}
