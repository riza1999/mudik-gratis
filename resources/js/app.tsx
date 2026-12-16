import { createInertiaApp, router, type ResolvedComponent } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';

// Dimuat per halaman, supaya JavaScript halaman publik tetap kecil.
const halaman = import.meta.glob<{ default: ResolvedComponent }>('./pages/**/*.tsx');

// Pindah halaman: fokus ke isi, supaya tidak jatuh ke body. Menyaring di halaman yang sama dibiarkan.
let jalur = location.pathname;
router.on('navigate', (event) => {
    const tujuan = new URL(event.detail.page.url, location.origin).pathname;
    if (event.detail.type !== 'initial' && tujuan !== jalur) {
        // Menunggu React selesai memasang halaman baru.
        setTimeout(() => document.getElementById('isi')?.focus({ preventScroll: true }));
    }
    jalur = tujuan;
});

createInertiaApp({
    title: (judul) => `${judul} · Dishub`,
    resolve: (nama) => halaman[`./pages/${nama}.tsx`]().then((modul) => modul.default),
    setup({ el, App, props }) {
        createRoot(el!).render(<App {...props} />);
    },
});
