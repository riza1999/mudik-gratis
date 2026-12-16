import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { cpSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        laravel({ input: ['resources/css/app.css', 'resources/js/app.tsx'], refresh: true }),
        react(),
        tailwindcss(),
        // Decoder gambar pdf.js (lihat pdf-kk.tsx) harus bisa diambil dengan nama aslinya.
        { name: 'salin-wasm-pdfjs', buildStart: () => cpSync('node_modules/pdfjs-dist/wasm', 'public/pdfjs-wasm', { recursive: true }) },
    ],
    resolve: {
        alias: [
            { find: '@', replacement: fileURLToPath(new URL('./resources/js', import.meta.url)) },
            { find: /^pdfjs-dist$/, replacement: 'pdfjs-dist/legacy/build/pdf.mjs' },
        ],
    },
});
