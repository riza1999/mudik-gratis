import { Link, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Sidebar, SidebarContent, SidebarMenu, SidebarMenuButton, SidebarMenuItem, SidebarProvider, useSidebar } from '@/components/ui/sidebar';
import LayoutPetugas from '@/layouts/layout-petugas';

const MENU = [
    { href: '/admin', label: 'Dashboard' },
    { href: '/admin/pendaftaran', label: 'Pendaftaran' },
    { href: '/admin/program', label: 'Program' },
    { href: '/admin/rute', label: 'Rute' },
    { href: '/admin/pembagian', label: 'Pembagian bis' },
    { href: '/admin/notifikasi', label: 'Notifikasi email' },
    { href: '/admin/log', label: 'Log audit' },
    { href: '/admin/akun', label: 'Akun petugas' },
];

function Menu({ path }: { path: string }) {
    const { setOpenMobile } = useSidebar();

    return (
        <SidebarMenu>
            {MENU.map((item) => {
                const aktif = item.href === '/admin' ? path === item.href : path === item.href || path.startsWith(`${item.href}/`);
                return (
                    <SidebarMenuItem key={item.href}>
                        <SidebarMenuButton
                            asChild
                            isActive={aktif}
                            className="text-primary hover:bg-secondary hover:text-primary active:bg-secondary active:text-primary data-[active=true]:bg-aksi data-[active=true]:text-aksi-foreground h-auto min-h-11 px-3 text-base font-semibold data-[active=true]:font-semibold"
                        >
                            {/* Ditutup juga saat memilih halaman yang sedang dibuka. */}
                            <Link href={item.href} aria-current={aktif ? 'page' : undefined} onClick={() => setOpenMobile(false)}>
                                {item.label}
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                );
            })}
        </SidebarMenu>
    );
}

/**
 * Halaman admin: sidebar yang bisa diciutkan di layar lebar, laci di ponsel.
 * `bagian` menimpa penanda aktif kalau halaman berada di bawah menu lain daripada alamatnya.
 */
export default function LayoutAdmin({ bagian, children }: { bagian?: string; children: ReactNode }) {
    const url = usePage().url.split('?')[0];
    // Setiap halaman memasang layout baru, jadi keadaan ciut dibaca lagi dari cookie milik Sidebar.
    const [terbuka] = useState(() => !document.cookie.includes('sidebar_state=false'));

    return (
        <SidebarProvider defaultOpen={terbuka} className="block">
            <LayoutPetugas
                beranda="/admin"
                lebar
                samping={
                    // Mulai di bawah header petugas (tinggi 3.75rem).
                    <Sidebar className="top-15 h-[calc(100svh-3.75rem)]">
                        {/* Di laci ponsel, ruang atas untuk tombol tutup. */}
                        <SidebarContent className="overscroll-contain p-2 max-md:pt-15">
                            <nav aria-label="Menu admin">
                                <Menu path={bagian ?? url} />
                            </nav>
                        </SidebarContent>
                    </Sidebar>
                }
            >
                {children}
            </LayoutPetugas>
        </SidebarProvider>
    );
}
