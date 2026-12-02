import { Head } from '@inertiajs/react';
import { Clock } from 'lucide-react';

import { Alert } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import LayoutPublik from '@/layouts/layout-publik';

export default function TerlaluBanyak({ detik }: { detik: number }) {
    return (
        <LayoutPublik>
            <Head title="Terlalu banyak percobaan" />

            <div className="space-y-5">
                <h1 className="text-2xl font-bold">Terlalu banyak percobaan</h1>
                <Alert variant="bahaya" role="alert">
                    <Clock aria-hidden />
                    <div>
                        <p className="font-semibold">Terlalu banyak permintaan dari perangkat atau jaringan Anda.</p>
                        <p>Tunggu {detik} detik, lalu coba lagi. Kalau tadi Anda mengirim formulir, kembali dengan tombol kembali di browser.</p>
                    </div>
                </Alert>
                <Button asChild variant="outline">
                    <a href="/">← Beranda</a>
                </Button>
            </div>
        </LayoutPublik>
    );
}
