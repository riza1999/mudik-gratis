import { RotateCcw, RotateCw } from 'lucide-react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';

/**
 * Pratinjau file KK yang bisa diputar per 90°. Bingkainya yang diputar, jadi file tidak dimuat ulang
 * (setiap pemuatan tercatat di log audit) dan file aslinya tidak berubah.
 */
export function PratinjauKk({ src, kode }: { src: string; kode: string }) {
    const [putaran, setPutaran] = useState(0);
    const miring = putaran % 180 !== 0;

    return (
        <>
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h2 id="judul-kk" className="text-lg font-bold">
                    File KK
                </h2>
                <div className="flex gap-2">
                    <Button type="button" variant="outline" onClick={() => setPutaran((p) => p - 90)}>
                        <RotateCcw aria-hidden /> Putar kiri
                    </Button>
                    <Button type="button" variant="outline" onClick={() => setPutaran((p) => p + 90)}>
                        <RotateCw aria-hidden /> Putar kanan
                    </Button>
                </div>
            </div>
            {/* Saat miring, lebar dan tinggi bingkai ditukar agar tetap pas di kotaknya. */}
            <div className="bg-card relative h-[70vh] w-full overflow-hidden rounded-lg border [container-type:size]">
                <iframe
                    src={src}
                    title={`File KK ${kode}`}
                    className={`absolute top-1/2 left-1/2 max-w-none -translate-x-1/2 -translate-y-1/2 ${miring ? 'h-[100cqw] w-[100cqh]' : 'h-[100cqh] w-[100cqw]'}`}
                    style={{ rotate: `${putaran}deg` }}
                />
            </div>
        </>
    );
}
