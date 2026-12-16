import type { ReactNode } from 'react';

/**
 * Layar lebar: ruang kerja setinggi layar, data di kiri (digulir sendiri), file KK di kanan, dan
 * tombol keputusan menempel di bawah kolom data. Layar sempit: data, file KK, lalu keputusan.
 */
export function RuangVerifikasi({ kk, keputusan, children }: { kk: ReactNode; keputusan: ReactNode; children: ReactNode }) {
    if (!kk) {
        return (
            <div className="max-w-3xl space-y-4">
                {children}
                {keputusan}
            </div>
        );
    }

    return (
        // --atas: jarak dari puncak halaman, diukur tiap render karena pesan di atasnya bisa muncul atau hilang.
        <div
            ref={(el) => el?.style.setProperty('--atas', `${el.getBoundingClientRect().top + window.scrollY}px`)}
            className="grid gap-4 lg:h-[calc(100svh-var(--atas,8.75rem)-0.75rem)] lg:min-h-128 lg:grid-cols-[minmax(20rem,26rem)_1fr] lg:grid-rows-[minmax(0,1fr)_auto] lg:gap-y-3"
        >
            <div className="space-y-4 lg:col-start-1 lg:overflow-y-auto lg:pr-1">{children}</div>
            <section aria-labelledby="judul-kk" className="h-[70svh] min-w-0 lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:h-auto lg:min-h-0">
                {kk}
            </section>
            {keputusan && <div className="lg:col-start-1">{keputusan}</div>}
        </div>
    );
}
