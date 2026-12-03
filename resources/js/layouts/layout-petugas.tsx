import { usePage } from '@inertiajs/react';
import { CircleCheck, LogOut } from 'lucide-react';
import type { ReactNode } from 'react';

import { Alert } from '@/components/ui/alert';
import { cn } from '@/lib/utils';

type Props = { pengguna: { nama: string; peran: string }; pesan: string | null };

type PropsLayout = { beranda: string; lebar?: boolean; samping?: ReactNode; children: ReactNode };

/**
 * Kerangka halaman petugas: nama, peran, dan tombol keluar menempel di atas saat digulir.
 * `beranda` adalah halaman awal peran itu. `lebar` untuk halaman yang dirancang di layar lebar.
 * `samping` adalah menu: di atas isi pada layar kecil, di kiri pada layar lebar.
 */
export default function LayoutPetugas({ beranda, lebar = false, samping, children }: PropsLayout) {
    const { pengguna, pesan } = usePage<Props>().props;
    const wadah = cn('mx-auto w-full px-4', lebar ? 'max-w-7xl' : 'max-w-3xl');
    const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;

    return (
        <div className="min-h-dvh">
            {/* Cincin fokus bawaan kurang kontras di atas biru. */}
            <header className="bg-primary text-primary-foreground sticky top-0 z-10 [&_:focus-visible]:outline-white">
                <div className={cn(wadah, 'flex items-center justify-between gap-3 py-2')}>
                    <a href={beranda} className="flex min-h-11 min-w-0 items-center gap-3">
                        <img src="/img/logo-dishub.png" alt="Mudik Gratis" width={88} height={30} className="box-content h-7.5 w-auto rounded-md bg-white p-1" />
                        <span className="min-w-0 text-sm leading-tight">
                            <span className="block truncate font-bold">{pengguna.nama}</span>
                            <span className="block text-xs">{pengguna.peran}</span>
                        </span>
                    </a>
                    {/* Formulir biasa: keluar memuat ulang halaman penuh. */}
                    <form method="post" action="/logout">
                        <input type="hidden" name="_token" value={csrf} />
                        <button type="submit" className="flex min-h-11 cursor-pointer items-center gap-2 font-semibold underline">
                            <LogOut aria-hidden className="size-5" />
                            Keluar
                        </button>
                    </form>
                </div>
            </header>

            <div className={cn(wadah, 'py-6', samping && 'md:grid md:grid-cols-[13rem_minmax(0,1fr)] md:items-start md:gap-6')}>
                {samping}
                <main className="min-w-0">
                    {pesan && (
                        <Alert variant="berhasil" role="status" className="mb-5">
                            <CircleCheck aria-hidden />
                            <p className="font-semibold">{pesan}</p>
                        </Alert>
                    )}
                    {children}
                </main>
            </div>
        </div>
    );
}
