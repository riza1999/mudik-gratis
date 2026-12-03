export type Ringkasan = { hadir: number; tidakHadir: number; belum: number };

/** Jumlah orang (balita ikut) per tanda kehadiran. */
export function RingkasanKehadiran({ ringkasan }: { ringkasan: Ringkasan }) {
    return (
        <span className="flex flex-wrap gap-2 text-sm font-semibold">
            <span className="bg-berhasil text-berhasil-foreground rounded-md px-2 py-1">Hadir {ringkasan.hadir}</span>
            <span className="bg-bahaya text-bahaya-foreground rounded-md px-2 py-1">Tidak hadir {ringkasan.tidakHadir}</span>
            <span className="bg-muted text-muted-foreground rounded-md px-2 py-1">Belum {ringkasan.belum}</span>
        </span>
    );
}
