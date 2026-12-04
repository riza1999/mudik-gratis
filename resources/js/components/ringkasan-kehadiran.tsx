import { Badge } from '@/components/ui/badge';

const LABEL = 'rounded-md px-2 py-1 text-sm font-semibold';

export type Ringkasan = { hadir: number; tidakHadir: number; belum: number };

/** Jumlah orang (balita ikut) per tanda kehadiran. */
export function RingkasanKehadiran({ ringkasan }: { ringkasan: Ringkasan }) {
    return (
        <span className="flex flex-wrap gap-2">
            <Badge className={`${LABEL} bg-berhasil text-berhasil-foreground`}>Hadir {ringkasan.hadir}</Badge>
            <Badge className={`${LABEL} bg-bahaya text-bahaya-foreground`}>Tidak hadir {ringkasan.tidakHadir}</Badge>
            <Badge className={`${LABEL} bg-muted text-muted-foreground`}>Belum {ringkasan.belum}</Badge>
        </span>
    );
}
