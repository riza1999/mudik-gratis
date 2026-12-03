import { Link } from '@inertiajs/react';

import { Button } from '@/components/ui/button';

export type Halaman = { kini: number; terakhir: number; sebelumnya: string | null; berikutnya: string | null };

type Props = { label: string; halaman: Halaman; teks?: [sebelumnya: string, berikutnya: string] };

export default function NavigasiHalaman({ label, halaman, teks = ['Sebelumnya', 'Berikutnya'] }: Props) {
    // Juga tampil kalau nomor halaman di URL melewati halaman terakhir.
    if (halaman.terakhir <= 1 && !halaman.sebelumnya) {
        return null;
    }

    return (
        <nav aria-label={label} className="flex flex-wrap items-center gap-3">
            {halaman.sebelumnya && (
                <Button asChild variant="outline">
                    <Link href={halaman.sebelumnya}>← {teks[0]}</Link>
                </Button>
            )}
            <span className="text-sm">
                Halaman {halaman.kini} dari {halaman.terakhir}
            </span>
            {halaman.berikutnya && (
                <Button asChild variant="outline">
                    <Link href={halaman.berikutnya}>{teks[1]} →</Link>
                </Button>
            )}
        </nav>
    );
}
