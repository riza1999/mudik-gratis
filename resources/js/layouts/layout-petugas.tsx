import { usePage } from '@inertiajs/react';
import { CircleCheck, LogOut } from 'lucide-react';
import type { ReactNode } from 'react';

import { Alert } from '@/components/ui/alert';

type Props = { pengguna: { nama: string; peran: string }; pesan: string | null };

/**
 * Kerangka halaman petugas: nama, peran, dan tombol keluar menempel di atas saat digulir.
 * `beranda` adalah halaman awal peran itu.
 */
export default function LayoutPetugas({ beranda, children }: { beranda: string; children: ReactNode }) {
    const { pengguna, pesan } = usePage<Props>().props;
    const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;

    return (
        <div className="min-h-dvh">
            {/* Cincin fokus bawaan kurang kontras di atas biru. */}
            <header className="bg-primary text-primary-foreground sticky top-0 z-10 [&_:focus-visible]:outline-white">
                <div className="mx-auto flex max-w-3xl items-center justify-between gap-3 px-4 py-2">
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

            <main className="mx-auto w-full max-w-3xl px-4 py-6">
                {pesan && (
                    <Alert variant="berhasil" role="status" className="mb-5">
                        <CircleCheck aria-hidden />
                        <p className="font-semibold">{pesan}</p>
                    </Alert>
                )}
                {children}
            </main>
        </div>
    );
}
