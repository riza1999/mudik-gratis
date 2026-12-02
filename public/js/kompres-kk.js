// Foto KK (JPG/PNG) yang besar dikecilkan di browser sebelum diunggah. PDF tidak diubah.
// Kalau gagal, file asli yang dikirim; server tetap memvalidasi tipe dan ukuran.
(() => {
    const isian = document.querySelector('input[name="file_kk"]');
    const info = document.getElementById('info-kk');
    if (!isian || !window.createImageBitmap || !window.DataTransfer) return;
    const tombol = isian.form.querySelector('button[type="submit"]');

    const PERLU_KOMPRES = 1024 * 1024; // di bawah ini unggahan sudah cukup ringan
    const TARGET = 2 * 1024 * 1024;
    const BATAS = 5 * 1024 * 1024;
    // Dicoba berurutan sampai di bawah TARGET: [sisi terpanjang, mutu JPEG]. Teks KK harus tetap terbaca.
    const TAHAP = [[2560, 0.85], [2560, 0.7], [2048, 0.7], [1600, 0.65]];

    const kompres = async (file) => {
        const gambar = await createImageBitmap(file, { imageOrientation: 'from-image' });
        const kanvas = document.createElement('canvas');
        let hasil = null;
        for (const [sisi, mutu] of TAHAP) {
            const skala = Math.min(1, sisi / Math.max(gambar.width, gambar.height));
            kanvas.width = Math.round(gambar.width * skala);
            kanvas.height = Math.round(gambar.height * skala);
            const konteks = kanvas.getContext('2d');
            konteks.fillStyle = '#fff'; // PNG transparan tidak menjadi hitam
            konteks.fillRect(0, 0, kanvas.width, kanvas.height);
            konteks.drawImage(gambar, 0, 0, kanvas.width, kanvas.height);
            hasil = await new Promise((selesai) => kanvas.toBlob(selesai, 'image/jpeg', mutu));
            if (hasil && hasil.size <= TARGET) break;
        }
        gambar.close();
        return hasil;
    };

    const ukuran = (byte) => `${(byte / 1024 / 1024).toLocaleString('id-ID', { maximumFractionDigits: 1 })} MB`;
    const beriTahu = (pesan) => {
        info.textContent = pesan;
        info.hidden = pesan === '';
    };
    let giliran = 0;

    isian.addEventListener('change', async () => {
        const ini = ++giliran;
        const file = isian.files[0];
        beriTahu('');
        tombol.disabled = false;
        if (!file) return;
        const terlaluBesar = (byte) => beriTahu(`Ukuran file ${ukuran(byte)}, lebih dari 5 MB. Pilih file yang lebih kecil.`);
        if (!['image/jpeg', 'image/png'].includes(file.type) || file.size <= PERLU_KOMPRES) {
            if (file.size > BATAS) terlaluBesar(file.size);
            return;
        }

        // Tombol kirim ditahan supaya file asli tidak terkirim saat kompresi belum selesai.
        tombol.disabled = true;
        beriTahu('Memperkecil foto…');
        let akhir = file;
        try {
            const hasil = await kompres(file);
            if (ini !== giliran) return; // pendaftar sudah memilih file lain
            if (hasil && hasil.size < file.size) {
                akhir = new File([hasil], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
                const wadah = new DataTransfer();
                wadah.items.add(akhir);
                isian.files = wadah.files;
            }
        } catch {
            if (ini !== giliran) return;
        }
        tombol.disabled = false;
        if (akhir.size > BATAS) {
            terlaluBesar(akhir.size);
        } else {
            beriTahu(akhir === file ? '' : `Foto diperkecil dari ${ukuran(file.size)} menjadi ${ukuran(akhir.size)}.`);
        }
    });
})();
