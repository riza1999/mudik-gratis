import { router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { Button } from '@/components/ui/button';

export function CariPendaftaran({ awal = '' }: { awal?: string }) {
    const [cari, setCari] = useState(awal);
    const [sibuk, setSibuk] = useState(false);

    function kirim(e: FormEvent) {
        e.preventDefault();
        router.get('/verifikator', { cari }, { onStart: () => setSibuk(true), onFinish: () => setSibuk(false) });
    }

    return (
        <form onSubmit={kirim} role="search" className="flex max-w-xl gap-2">
            <input
                value={cari}
                onChange={(e) => setCari(e.target.value)}
                required
                placeholder="Kode, nomor KK, atau nama"
                aria-label="Cari pendaftaran"
                className="border-input bg-card min-h-11 min-w-0 flex-1 rounded-md border px-3 text-lg"
            />
            <Button type="submit" variant="outline" disabled={sibuk}>
                <Search aria-hidden />
                {sibuk ? 'Mencari…' : 'Cari'}
            </Button>
        </form>
    );
}
