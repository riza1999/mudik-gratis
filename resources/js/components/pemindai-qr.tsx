import { Camera, CameraOff } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

import { Alert } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';

type JsQr = (piksel: Uint8ClampedArray, lebar: number, tinggi: number) => { data: string } | null;

declare global {
    interface Window {
        jsQR?: JsQr;
    }
}

/** jsQR (Apache-2.0, https://github.com/cozmo/jsQR) versi 1.4.0 di public/js, dimuat saat pertama dipakai. */
function muatJsQr(): Promise<JsQr> {
    if (window.jsQR) return Promise.resolve(window.jsQR);

    return new Promise((berhasil, gagal) => {
        const skrip = document.createElement('script');
        skrip.src = '/js/jsQR.js';
        skrip.onload = () => berhasil(window.jsQR!);
        skrip.onerror = () => {
            skrip.remove();
            gagal(new Error('jsQR gagal dimuat'));
        };
        document.head.append(skrip);
    });
}

/** Tombol pindai QR dengan kamera. Tanpa kamera (atau bukan HTTPS) tidak tampil; kode tetap bisa diketik. */
export function PemindaiQr({ onHasil }: { onHasil: (teks: string) => void }) {
    const video = useRef<HTMLVideoElement>(null);
    const aliran = useRef<MediaStream | null>(null);
    // Naik setiap kali kamera dihentikan, supaya permintaan yang masih berjalan tahu dirinya sudah batal.
    const putaran = useRef(0);
    const meminta = useRef(false);
    const [aktif, setAktif] = useState(false);
    const [galat, setGalat] = useState(false);

    function berhenti() {
        putaran.current++;
        aliran.current?.getTracks().forEach((jalur) => jalur.stop());
        aliran.current = null;
        setAktif(false);
    }

    useEffect(() => {
        window.addEventListener('pagehide', berhenti);

        return () => {
            window.removeEventListener('pagehide', berhenti);
            berhenti();
        };
    }, []);

    if (!navigator.mediaDevices?.getUserMedia) return null;

    async function mulai() {
        if (aliran.current) return berhenti();
        if (meminta.current) return;
        meminta.current = true;
        setGalat(false);
        const ini = putaran.current;
        try {
            const jsQR = await muatJsQr();
            const kamera = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            // Halaman sudah ditinggalkan selagi menunggu izin: matikan lagi.
            if (ini !== putaran.current) return kamera.getTracks().forEach((jalur) => jalur.stop());
            aliran.current = kamera;
            const layar = video.current!;
            layar.srcObject = kamera;
            setAktif(true);
            await layar.play();

            const kanvas = document.createElement('canvas');
            const gambar = kanvas.getContext('2d', { willReadFrequently: true })!;
            const baca = () => {
                if (aliran.current !== kamera) return;
                if (layar.readyState === layar.HAVE_ENOUGH_DATA) {
                    kanvas.width = layar.videoWidth;
                    kanvas.height = layar.videoHeight;
                    gambar.drawImage(layar, 0, 0);
                    const piksel = gambar.getImageData(0, 0, kanvas.width, kanvas.height);
                    const hasil = jsQR(piksel.data, piksel.width, piksel.height);
                    if (hasil?.data) {
                        berhenti();
                        onHasil(hasil.data);
                        return;
                    }
                }
                requestAnimationFrame(baca);
            };
            baca();
        } catch {
            // Petugas menutup kamera saat masih disiapkan: bukan galat.
            if (ini !== putaran.current) return;
            berhenti();
            setGalat(true);
        } finally {
            meminta.current = false;
        }
    }

    return (
        <div className="space-y-3">
            <Button type="button" variant="aksi" onClick={mulai} className="min-h-14 w-full text-lg">
                {aktif ? <CameraOff aria-hidden /> : <Camera aria-hidden />}
                {aktif ? 'Tutup kamera' : 'Pindai QR'}
            </Button>
            <video ref={video} playsInline muted hidden={!aktif} className="w-full rounded-lg bg-black" />
            {galat && (
                <Alert variant="bahaya" role="alert">
                    <CameraOff aria-hidden />
                    <p className="font-semibold">Kamera tidak bisa dibuka. Ketik kode pendaftaran secara manual.</p>
                </Alert>
            )}
        </div>
    );
}
