import { Link, usePage } from '@inertiajs/react';
import { Menu } from 'lucide-react';
import { useState, type ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import LayoutPetugas from '@/layouts/layout-petugas';
import { cn } from '@/lib/utils';

// `inertia: false` untuk halaman yang masih Blade: dibuka dengan muat halaman penuh.
const MENU = [
    { href: '/admin', label: 'Dasbor', inertia: true },
    { href: '/admin/pendaftaran', label: 'Pendaftaran', inertia: true },
    { href: '/admin/program', label: 'Program dan jadwal', inertia: false },
    { href: '/admin/bis', label: 'Bis dan kuota', inertia: false },
    { href: '/admin/pembagian', label: 'Pembagian bis', inertia: false },
    { href: '/admin/log', label: 'Log audit', inertia: false },
    { href: '/admin/arsip', label: 'Arsip program', inertia: false },
    { href: '/admin/akun', label: 'Akun petugas', inertia: false },
];

/**
 * Halaman admin: sidebar di layar lebar, menu yang bisa dibuka di ponsel.
 * `bagian` menimpa penanda aktif kalau halaman berada di bawah menu lain daripada alamatnya.
 */
export default function LayoutAdmin({ bagian, children }: { bagian?: string; children: ReactNode }) {
    const url = usePage().url.split('?')[0];
    const path = bagian ?? url;
    const [buka, setBuka] = useState(false);

    const menu = (
        <nav aria-label="Menu admin" className="mb-5 md:sticky md:top-20 md:mb-0">
            <Button type="button" variant="outline" aria-expanded={buka} aria-controls="menu-admin" onClick={() => setBuka(!buka)} className="w-full md:hidden">
                <Menu aria-hidden />
                Menu
            </Button>
            <ul id="menu-admin" className={cn('mt-2 space-y-1 md:mt-0 md:block', !buka && 'hidden')}>
                {MENU.map((item) => {
                    const aktif = item.href === '/admin' ? path === item.href : path === item.href || path.startsWith(`${item.href}/`);
                    const Tautan = item.inertia ? Link : 'a';

                    return (
                        <li key={item.href}>
                            <Tautan
                                href={item.href}
                                aria-current={aktif ? 'page' : undefined}
                                className={cn('flex min-h-11 items-center rounded-md px-3 font-semibold', aktif ? 'bg-aksi text-aksi-foreground' : 'text-primary hover:bg-accent')}
                            >
                                {item.label}
                            </Tautan>
                        </li>
                    );
                })}
            </ul>
        </nav>
    );

    return (
        <LayoutPetugas beranda="/admin" lebar samping={menu}>
            {children}
        </LayoutPetugas>
    );
}
