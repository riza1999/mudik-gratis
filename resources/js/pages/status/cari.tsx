import { Head } from '@inertiajs/react';
import { CircleX, Search } from 'lucide-react';
import { useEffect, useState } from 'react';

import { Alert } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import LayoutPublik from '@/layouts/layout-publik';

export default function CariStatus({ tidakDitemukan }: { tidakDitemukan: boolean }) {
    const [mencari, setMencari] = useState(false);

    // Tombol kembali bisa memulihkan halaman apa adanya, termasuk tombol yang masih mati.
    useEffect(() => {
        const pulihkan = () => setMencari(false);
        window.addEventListener('pageshow', pulihkan);

        return () => window.removeEventListener('pageshow', pulihkan);
    }, []);

    return (
        <LayoutPublik>
            <Head title="Cek status pendaftaran" />

            <div className="space-y-5">
                <a href="/" className="text-primary inline-flex min-h-11 items-center underline">
                    ← Beranda
                </a>
                <h1 className="text-2xl font-bold">Cek status pendaftaran</h1>

                {tidakDitemukan && (
                    <Alert variant="bahaya" role="alert">
                        <CircleX aria-hidden />
                        <div>
                            <p className="font-semibold">Kode pendaftaran tidak ditemukan.</p>
                            <p>Periksa lagi 8 karakter kode Anda, lalu coba lagi. Kode tidak memakai angka 0 dan 1 atau huruf O, I, dan L.</p>
                        </div>
                    </Alert>
                )}

                <Card>
                    <CardContent>
                        {/* Muat halaman penuh: server merapikan kode lalu mengalihkan ke halaman status. */}
                        <form method="get" action="/status" onSubmit={() => setMencari(true)} className="space-y-3">
                            <label htmlFor="kode" className="block font-semibold">
                                Kode pendaftaran
                            </label>
                            <input
                                id="kode"
                                name="kode"
                                required
                                autoComplete="off"
                                autoCapitalize="characters"
                                spellCheck={false}
                                className="border-input bg-card min-h-11 w-full rounded-md border px-3 font-mono text-lg tracking-widest uppercase"
                            />
                            <Button type="submit" variant="aksi" disabled={mencari} className="w-full sm:w-auto">
                                <Search aria-hidden />
                                {mencari ? 'Mencari…' : 'Cek status'}
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </LayoutPublik>
    );
}
