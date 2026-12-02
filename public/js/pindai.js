// Pemindai QR di halaman check-in. Hasil pindai dikirim lewat formulir yang sama dengan ketikan manual.
// Memakai jsQR (Apache-2.0, https://github.com/cozmo/jsQR) versi 1.4.0 di js/jsQR.js.
(() => {
    const form = document.getElementById('form-pindai');
    const tombol = document.getElementById('tombol-pindai');
    const video = document.getElementById('kamera');
    const galat = document.getElementById('galat-kamera');
    const kanvas = document.createElement('canvas');
    const gambar = kanvas.getContext('2d', { willReadFrequently: true });
    let aliran = null;
    let meminta = false;

    // Tanpa kamera (atau bukan HTTPS) tombolnya tidak ditampilkan; kode tetap bisa diketik.
    if (!navigator.mediaDevices?.getUserMedia || !window.jsQR) return;
    tombol.hidden = false;

    const berhenti = () => {
        aliran?.getTracks().forEach((jalur) => jalur.stop());
        aliran = null;
        video.hidden = true;
        tombol.textContent = 'Pindai QR';
    };

    const baca = () => {
        if (!aliran) return;
        if (video.readyState === video.HAVE_ENOUGH_DATA) {
            kanvas.width = video.videoWidth;
            kanvas.height = video.videoHeight;
            gambar.drawImage(video, 0, 0);
            const piksel = gambar.getImageData(0, 0, kanvas.width, kanvas.height);
            const hasil = window.jsQR(piksel.data, piksel.width, piksel.height);
            if (hasil?.data) {
                berhenti();
                form.elements.kode.value = hasil.data;
                form.submit();
                return;
            }
        }
        requestAnimationFrame(baca);
    };

    tombol.addEventListener('click', async () => {
        if (aliran) return berhenti();
        if (meminta) return;
        meminta = true;
        galat.hidden = true;
        let dibuka = null;
        try {
            dibuka = aliran = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            video.srcObject = aliran;
            video.hidden = false;
            tombol.textContent = 'Tutup kamera';
            await video.play();
            baca();
        } catch {
            // Petugas menutup kamera saat masih disiapkan: bukan galat.
            if (dibuka && aliran !== dibuka) return;
            berhenti();
            galat.textContent = 'Kamera tidak bisa dibuka. Ketik kode pendaftaran secara manual.';
            galat.hidden = false;
        } finally {
            meminta = false;
        }
    });

    window.addEventListener('pagehide', berhenti);
})();
