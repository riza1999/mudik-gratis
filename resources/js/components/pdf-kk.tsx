import { Document, Page, pdfjs } from 'react-pdf';
// Build legacy untuk browser kantor yang belum terbaru; `?worker&url` supaya hasilnya .js, bukan .mjs.
import workerUrl from 'pdfjs-dist/legacy/build/pdf.worker.min.mjs?worker&url';

pdfjs.GlobalWorkerOptions.workerSrc = workerUrl;

// Pemindai sering memakai JBIG2/JPEG 2000, yang butuh wasm (disalin oleh vite.config.ts).
const OPSI = { wasmUrl: '/pdfjs-wasm/' };

/** Satu halaman PDF, dirender besar supaya tetap tajam saat di-zoom lalu dipaskan ke kotaknya. */
export default function PdfKk({ url, halaman, onJumlah }: { url: string; halaman: number; onJumlah: (jumlah: number) => void }) {
    return (
        <Document
            file={url}
            options={OPSI}
            onLoadSuccess={(pdf) => onJumlah(pdf.numPages)}
            loading={<p className="p-4">Memuat file KK…</p>}
            error={<p className="p-4">PDF tidak bisa ditampilkan. Buka di tab baru.</p>}
            className="h-full w-full"
        >
            <Page
                pageNumber={halaman}
                width={2400}
                devicePixelRatio={1}
                renderTextLayer={false}
                renderAnnotationLayer={false}
                className="h-full w-full bg-transparent! [&_canvas]:h-full! [&_canvas]:w-full! [&_canvas]:object-contain"
            />
        </Document>
    );
}
