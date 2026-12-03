import { router } from '@inertiajs/react';
import { useEffect, useRef } from 'react';

/**
 * Tiap useForm menyimpan galatnya sendiri. Di halaman dengan banyak formulir, galat lama dibuang
 * begitu aksi apa pun dikirim, supaya tidak tampil di samping pesan berhasil aksi lain.
 */
export function useBersihkanGalat(...formulir: { clearErrors: () => void }[]) {
    const terkini = useRef(formulir);
    terkini.current = formulir;

    useEffect(() => router.on('start', () => terkini.current.forEach((f) => f.clearErrors())), []);
}
