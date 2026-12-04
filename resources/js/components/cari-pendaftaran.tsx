import { router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { ISIAN } from '@/components/isian';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

export function CariPendaftaran({ awal = '' }: { awal?: string }) {
    const [cari, setCari] = useState(awal);
    const [sibuk, setSibuk] = useState(false);

    function kirim(e: FormEvent) {
        e.preventDefault();
        router.get('/verifikator', { cari }, { onStart: () => setSibuk(true), onFinish: () => setSibuk(false) });
    }

    return (
        <form onSubmit={kirim} role="search" className="flex max-w-xl gap-2">
            <Input
                value={cari}
                onChange={(e) => setCari(e.target.value)}
                required
                placeholder="Kode, nomor KK, atau nama"
                aria-label="Cari pendaftaran"
                className={`${ISIAN} flex-1`}
            />
            <Button type="submit" variant="outline" disabled={sibuk}>
                <Search aria-hidden />
                {sibuk ? 'Mencari…' : 'Cari'}
            </Button>
        </form>
    );
}
