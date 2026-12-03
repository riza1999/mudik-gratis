import { useEffect, useRef, useState } from 'react';

type Turnstile = {
    render: (el: HTMLElement, opsi: Record<string, unknown>) => string;
    remove: (id: string) => void;
};

declare global {
    interface Window {
        turnstile?: Turnstile;
    }
}

const SKRIP = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
let memuat: Promise<Turnstile> | null = null;

function muatSkrip(): Promise<Turnstile> {
    memuat ??= new Promise<Turnstile>((selesai, gagal) => {
        const skrip = document.createElement('script');
        skrip.src = SKRIP;
        skrip.onload = () => selesai(window.turnstile!);
        skrip.onerror = () => {
            memuat = null; // boleh dicoba lagi
            skrip.remove();
            gagal();
        };
        document.head.append(skrip);
    });

    return memuat;
}

/**
 * Widget captcha Cloudflare Turnstile (ADR 0004). Token hanya berlaku sekali: untuk mengatur ulang,
 * ganti `key` komponen ini. `onToken('')` berarti belum ada token yang bisa dipakai.
 */
export default function WidgetTurnstile({ kunci, onToken }: { kunci: string; onToken: (token: string) => void }) {
    const wadah = useRef<HTMLDivElement>(null);
    const [gagalDimuat, setGagalDimuat] = useState(false);

    useEffect(() => {
        let id: string | null = null;
        let dilepas = false;
        onToken('');
        muatSkrip().then(
            (turnstile) => {
                if (dilepas) return;
                id = turnstile.render(wadah.current!, {
                    sitekey: kunci,
                    language: 'id',
                    size: 'flexible',
                    callback: onToken,
                    'expired-callback': () => onToken(''),
                    'error-callback': () => onToken(''),
                });
            },
            () => setGagalDimuat(true),
        );

        return () => {
            dilepas = true;
            if (id) window.turnstile?.remove(id);
        };
        // onToken sengaja tidak dipantau: widget tidak boleh dibuat ulang tiap render.
    }, [kunci]);

    return (
        <>
            <div ref={wadah} />
            {gagalDimuat && <p className="text-bahaya-foreground">Captcha gagal dimuat. Periksa koneksi, lalu tekan Kembali dan Lanjut untuk mencoba lagi.</p>}
        </>
    );
}
