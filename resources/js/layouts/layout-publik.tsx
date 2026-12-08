import { usePage } from '@inertiajs/react';
import { CircleCheck } from 'lucide-react';
import type { ReactNode } from 'react';

import { Alert } from '@/components/ui/alert';

type Pengguna = { nama: string; peran: string } | null;

/** Kerangka halaman publik. */
export default function LayoutPublik({ children, hero }: { children: ReactNode; hero?: ReactNode }) {
    // Halaman 429 dirender sebelum data bersama dipasang, jadi keduanya bisa tidak ada.
    const {
        component,
        props: { pengguna, pesan },
    } = usePage<{ pengguna?: Pengguna; pesan?: string | null }>();
    const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;

    return (
        <div className="flex min-h-dvh flex-col">
            {/* Cincin fokus bawaan kurang kontras di atas biru. */}
            <header className="bg-primary text-primary-foreground [&_:focus-visible]:outline-white">
                <div className="mx-auto flex max-w-3xl flex-wrap items-center justify-between gap-3 px-4 py-3">
                    <a href="/" className="flex items-center gap-3">
                        <img src="/img/logo-dishub.png" alt="" width={118} height={40} className="box-content h-10 w-auto rounded-md bg-white p-1.5" />
                        <span className="leading-tight">
                            <span className="block text-lg font-bold">Mudik Gratis</span>
                            <span className="block text-xs">Dinas Perhubungan Provinsi Kalimantan Tengah</span>
                        </span>
                    </a>
                    {pengguna && (
                        <form method="post" action="/logout" className="flex items-center gap-3 text-sm">
                            <input type="hidden" name="_token" value={csrf} />
                            <span>
                                {pengguna.nama} · {pengguna.peran}
                            </span>
                            <button type="submit" className="min-h-11 cursor-pointer font-semibold underline">
                                Keluar
                            </button>
                        </form>
                    )}
                </div>
            </header>

            {hero}

            <main className="mx-auto w-full max-w-3xl flex-1 px-4 py-6">
                {pesan && (
                    <Alert variant="berhasil" role="status" className="mb-5">
                        <CircleCheck aria-hidden />
                        <p className="font-semibold">{pesan}</p>
                    </Alert>
                )}
                {children}
            </main>

            {/*{!pengguna && component !== 'auth/masuk' && (*/}
            {/*    <footer className="text-muted-foreground mx-auto w-full max-w-3xl px-4 pb-4 text-sm">*/}
            {/*        <a href="/login" className="text-primary inline-flex min-h-11 items-center underline">*/}
            {/*            Masuk (admin, verifikator, petugas check-in)*/}
            {/*        </a>*/}
            {/*    </footer>*/}
            {/*)}*/}

            <footer className="text-muted-foreground border-t px-4 py-4 text-center text-sm">© {new Date().getFullYear()} Dinas Perhubungan Provinsi Kalimantan Tengah</footer>
        </div>
    );
}
