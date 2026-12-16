import { ChevronLeft, ChevronRight, ExternalLink, Maximize, RotateCcw, RotateCw, ZoomIn, ZoomOut } from 'lucide-react';
import { lazy, Suspense, useEffect, useRef, useState, type ComponentProps } from 'react';
import { TransformComponent, TransformWrapper, type ReactZoomPanPinchContentRef } from 'react-zoom-pan-pinch';

import { Button } from '@/components/ui/button';

// pdf.js besar; hanya diunduh kalau file KK-nya PDF.
const PdfKk = lazy(() => import('@/components/pdf-kk'));

type File = { url: string; pdf: boolean };

/**
 * Penampil file KK: zoom, geser, putar per 90°, dan layar penuh. File diambil sekali saja
 * (setiap pemuatan tercatat di log audit) dan file aslinya tidak berubah.
 * Pintasan: + / − zoom, R / Shift+R putar, 0 ulang.
 */
export function PratinjauKk({ src, kode }: { src: string; kode: string }) {
    const [file, setFile] = useState<File | null>(null);
    const [gagal, setGagal] = useState(false);
    const [putaran, setPutaran] = useState(0);
    const [halaman, setHalaman] = useState(1);
    const [jumlah, setJumlah] = useState(1);
    const bingkai = useRef<HTMLDivElement>(null);
    const zoom = useRef<ReactZoomPanPinchContentRef>(null);
    const miring = putaran % 180 !== 0;

    useEffect(() => {
        const batal = new AbortController();
        let url: string | undefined;

        fetch(src, { signal: batal.signal })
            .then(async (res) => {
                const jenis = res.headers.get('Content-Type') ?? '';
                // Sesi habis dialihkan ke halaman login, yang juga berstatus 200.
                if (!res.ok || !/^(image\/|application\/pdf)/.test(jenis)) {
                    throw new Error(jenis);
                }
                const isi = await res.blob();
                url = URL.createObjectURL(isi);
                setFile({ url, pdf: isi.type === 'application/pdf' });
            })
            .catch(() => batal.signal.aborted || setGagal(true));

        return () => {
            batal.abort();
            if (url) URL.revokeObjectURL(url);
        };
    }, [src]);

    function putar(derajat: number) {
        setPutaran((p) => p + derajat);
        zoom.current?.resetTransform(0);
    }

    function ulang() {
        setPutaran(0);
        zoom.current?.resetTransform();
    }

    function layarPenuh() {
        if (document.fullscreenElement) void document.exitFullscreen();
        else void bingkai.current?.requestFullscreen();
    }

    useEffect(() => {
        function tekan(e: KeyboardEvent) {
            // Jangan mengambil ketikan di isian atau dialog, dan pintasan browser seperti Cmd+R.
            if (e.ctrlKey || e.metaKey || e.altKey || (e.target as Element).closest?.('input, textarea, select, [role="dialog"], [role="alertdialog"]')) {
                return;
            }
            if (e.key === '+' || e.key === '=') zoom.current?.zoomIn();
            else if (e.key === '-') zoom.current?.zoomOut();
            else if (e.key === 'r') putar(90);
            else if (e.key === 'R') putar(-90);
            else if (e.key === '0') ulang();
        }

        window.addEventListener('keydown', tekan);

        return () => window.removeEventListener('keydown', tekan);
    }, []);

    return (
        <div ref={bingkai} className="bg-background flex h-full flex-col gap-2 [&:fullscreen]:p-3">
            <div className="flex flex-wrap items-center gap-2">
                <h2 id="judul-kk" className="mr-auto text-lg font-bold">
                    File KK
                </h2>
                {jumlah > 1 && (
                    <div className="flex items-center gap-1">
                        <Alat label="Halaman sebelumnya" disabled={halaman === 1} onClick={() => setHalaman(halaman - 1)}>
                            <ChevronLeft aria-hidden />
                        </Alat>
                        <span className="text-sm">
                            {halaman} / {jumlah}
                        </span>
                        <Alat label="Halaman berikutnya" disabled={halaman === jumlah} onClick={() => setHalaman(halaman + 1)}>
                            <ChevronRight aria-hidden />
                        </Alat>
                    </div>
                )}
                <Alat label="Perkecil (−)" onClick={() => zoom.current?.zoomOut()}>
                    <ZoomOut aria-hidden />
                </Alat>
                <Alat label="Perbesar (+)" onClick={() => zoom.current?.zoomIn()}>
                    <ZoomIn aria-hidden />
                </Alat>
                <Alat label="Putar kiri (Shift+R)" onClick={() => putar(-90)}>
                    <RotateCcw aria-hidden />
                </Alat>
                <Alat label="Putar kanan (R)" onClick={() => putar(90)}>
                    <RotateCw aria-hidden />
                </Alat>
                <Button type="button" variant="outline" className="h-11" title="Ulang tampilan (0)" onClick={ulang}>
                    Ulang
                </Button>
                {document.fullscreenEnabled && (
                    <Alat label="Layar penuh" onClick={layarPenuh}>
                        <Maximize aria-hidden />
                    </Alat>
                )}
                <Button asChild variant="outline" size="icon" className="size-11">
                    <a href={src} target="_blank" rel="noopener" aria-label="Buka di tab baru" title="Buka di tab baru">
                        <ExternalLink aria-hidden />
                    </a>
                </Button>
            </div>

            <div className="bg-card min-h-0 flex-1 cursor-grab overflow-hidden rounded-lg border active:cursor-grabbing">
                {gagal && (
                    <p role="alert" className="p-4">
                        File KK gagal dimuat. Muat ulang halaman, atau buka di tab baru.
                    </p>
                )}
                {!gagal && !file && (
                    <p role="status" className="p-4">
                        Memuat file KK…
                    </p>
                )}
                {file && (
                    <TransformWrapper ref={zoom} maxScale={8} wheel={{ step: 0.1 }}>
                        <TransformComponent wrapperClass="h-full! w-full!" contentClass="h-full! w-full!">
                            <div className="relative h-full w-full [container-type:size]">
                                {/* Saat miring, lebar dan tinggi ditukar agar tetap pas di kotaknya. */}
                                <div
                                    className={`absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 ${miring ? 'h-[100cqw] w-[100cqh]' : 'h-[100cqh] w-[100cqw]'}`}
                                    style={{ rotate: `${putaran}deg` }}
                                >
                                    {file.pdf ? (
                                        <Suspense fallback={<p className="p-4">Memuat file KK…</p>}>
                                            <PdfKk url={file.url} halaman={halaman} onJumlah={setJumlah} />
                                        </Suspense>
                                    ) : (
                                        <img src={file.url} alt={`File KK ${kode}`} draggable={false} className="h-full w-full object-contain" />
                                    )}
                                </div>
                            </div>
                        </TransformComponent>
                    </TransformWrapper>
                )}
            </div>
        </div>
    );
}

/** Tombol ikon di toolbar. */
function Alat({ label, ...props }: ComponentProps<typeof Button> & { label: string }) {
    return <Button type="button" variant="outline" size="icon" className="size-11" aria-label={label} title={label} {...props} />;
}
