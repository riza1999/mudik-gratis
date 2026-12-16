import { usePage } from '@inertiajs/react';
import { CircleCheck, LogOut } from 'lucide-react';
import type { ReactNode } from 'react';

import { TombolWhatsapp } from '@/components/tombol-whatsapp';
import { Alert } from '@/components/ui/alert';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { cn } from '@/lib/utils';

type Props = { pengguna: { nama: string; peran: string }; pesan: string | null };

type PropsLayout = { beranda: string; lebar?: boolean; samping?: ReactNode; children: ReactNode };

/**
 * Kerangka halaman petugas: nama, peran, dan tombol keluar menempel di atas saat digulir.
 * `beranda` adalah halaman awal peran itu. `lebar` untuk halaman yang dirancang di layar lebar.
 * `samping` adalah `Sidebar` (butuh `SidebarProvider` di luarnya); tombol pembukanya ada di header.
 */
export default function LayoutPetugas({ beranda, lebar = false, samping, children }: PropsLayout) {
    const halaman = usePage<Props>();
    const { pengguna, pesan } = halaman.props;
    // Hanya setelah verifikator memutuskan.
    const hubungi = halaman.flash.hubungi as string | undefined;
    const wadah = cn('mx-auto w-full px-4', lebar ? 'max-w-7xl' : 'max-w-3xl');
    const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;

    return (
        <div data-petugas className="min-h-dvh">
            <a href="#isi" className="bg-card text-primary sr-only font-semibold underline focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-20 focus:rounded-md focus:px-4 focus:py-3">
                Lewati ke isi
            </a>
            {/* Cincin fokus bawaan kurang kontras di atas biru. */}
            <header className="bg-primary text-primary-foreground sticky top-0 z-10 [&_:focus-visible]:outline-white">
                <div className={cn(wadah, 'flex items-center justify-between gap-3 py-2')}>
                    {samping && <SidebarTrigger className="size-11 shrink-0 focus-visible:border-white focus-visible:ring-white hover:bg-white/15 hover:text-white [&_svg:not([class*='size-'])]:size-6" />}
                    <a href={beranda} className="mr-auto flex min-h-11 min-w-0 items-center gap-3">
                        <img src="/img/logo-dishub.png" alt="Mudik Gratis" width={88} height={30} className="box-content h-7.5 w-auto rounded-md bg-white p-1 max-[359px]:hidden" />
                        <span className="min-w-0 text-sm leading-tight">
                            <span className="block font-bold break-words">{pengguna.nama}</span>
                            <span className="block text-xs">{pengguna.peran}</span>
                        </span>
                    </a>
                    {/* Formulir biasa: keluar memuat ulang halaman penuh. */}
                    <form method="post" action="/logout">
                        <input type="hidden" name="_token" value={csrf} />
                        <button type="submit" className="flex min-h-11 cursor-pointer items-center gap-2 font-semibold underline">
                            <LogOut aria-hidden size={20} strokeWidth={2} absoluteStrokeWidth />
                            Keluar
                        </button>
                    </form>
                </div>
            </header>

            <div className="flex">
                {samping}
                {/* Bisa difokus supaya tautan lewati dan perpindahan halaman mendarat di sini. */}
                <main id="isi" tabIndex={-1} className={cn(wadah, 'min-w-0 py-6 focus:outline-none')}>
                    {pesan && (
                        <Alert variant="berhasil" role="status" className="mb-5">
                            <CircleCheck aria-hidden />
                            <div className="space-y-2">
                                <p className="font-semibold">{pesan}</p>
                                {hubungi && <TombolWhatsapp href={hubungi} />}
                            </div>
                        </Alert>
                    )}
                    {children}
                </main>
            </div>
        </div>
    );
}
