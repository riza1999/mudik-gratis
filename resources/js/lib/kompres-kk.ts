// Foto KK (JPG/PNG) yang besar dikecilkan di browser sebelum diunggah. PDF tidak diubah.
// Kalau gagal, file asli yang dikirim; server tetap memvalidasi tipe dan ukuran.
// Perilakunya sama dengan public/js/kompres-kk.js (masih dipakai formulir kirim ulang Blade).

const PERLU_KOMPRES = 1024 * 1024; // di bawah ini unggahan sudah cukup ringan
const TARGET = 2 * 1024 * 1024;
export const BATAS_FILE_KK = 5 * 1024 * 1024;
// Dicoba berurutan sampai di bawah TARGET: [sisi terpanjang, mutu JPEG]. Teks KK harus tetap terbaca.
const TAHAP = [
    [2560, 0.85],
    [2560, 0.7],
    [2048, 0.7],
    [1600, 0.65],
];

export const ukuran = (byte: number) => `${(byte / 1024 / 1024).toLocaleString('id-ID', { maximumFractionDigits: 1 })} MB`;

export const perluDikompres = (file: File) =>
    'createImageBitmap' in window && ['image/jpeg', 'image/png'].includes(file.type) && file.size > PERLU_KOMPRES;

async function perkecil(file: File): Promise<Blob | null> {
    const gambar = await createImageBitmap(file, { imageOrientation: 'from-image' });
    const kanvas = document.createElement('canvas');
    let hasil: Blob | null = null;
    for (const [sisi, mutu] of TAHAP) {
        const skala = Math.min(1, sisi / Math.max(gambar.width, gambar.height));
        kanvas.width = Math.round(gambar.width * skala);
        kanvas.height = Math.round(gambar.height * skala);
        const konteks = kanvas.getContext('2d')!;
        konteks.fillStyle = '#fff'; // PNG transparan tidak menjadi hitam
        konteks.fillRect(0, 0, kanvas.width, kanvas.height);
        konteks.drawImage(gambar, 0, 0, kanvas.width, kanvas.height);
        hasil = await new Promise<Blob | null>((selesai) => kanvas.toBlob(selesai, 'image/jpeg', mutu));
        if (hasil && hasil.size <= TARGET) break;
    }
    gambar.close();

    return hasil;
}

/** File yang dikirim: foto yang diperkecil, atau file asli kalau tidak lebih kecil atau gagal. */
export async function kompresKk(file: File): Promise<File> {
    try {
        const hasil = await perkecil(file);
        if (hasil && hasil.size < file.size) {
            return new File([hasil], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
        }
    } catch {
        // pakai file asli
    }

    return file;
}
