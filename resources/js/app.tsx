import { createInertiaApp, type ResolvedComponent } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';

// Dimuat per halaman, supaya JavaScript halaman publik tetap kecil.
const halaman = import.meta.glob<{ default: ResolvedComponent }>('./pages/**/*.tsx');

createInertiaApp({
    title: (judul) => `${judul} · Dishub`,
    resolve: (nama) => halaman[`./pages/${nama}.tsx`]().then((modul) => modul.default),
    setup({ el, App, props }) {
        createRoot(el!).render(<App {...props} />);
    },
});
