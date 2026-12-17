import { useForm } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';

import { Isian } from '@/components/isian';
import { Button } from '@/components/ui/button';

/** Email pendaftar di detail admin, untuk membetulkan salah ketik. Menyimpan tidak mengirim email apa pun. */
export function UbahEmail({ url, email }: { url: string; email: string | null }) {
    const { data, setData, put, processing, errors, clearErrors } = useForm({ email: email ?? '' });
    const [terbuka, setTerbuka] = useState(false);

    function buka() {
        setData('email', email ?? '');
        clearErrors();
        setTerbuka(true);
    }

    function kirim(e: FormEvent) {
        e.preventDefault();
        put(`${url}/email`, { preserveScroll: true, onSuccess: () => setTerbuka(false) });
    }

    if (!terbuka) {
        return (
            <div className="flex flex-wrap items-center gap-2">
                <span className="font-mono break-all">{email ?? '(belum diisi)'}</span>
                <Button type="button" variant="outline" className="h-11" onClick={buka}>
                    {email ? 'Ubah email' : 'Isi email'}
                </Button>
            </div>
        );
    }

    return (
        <form onSubmit={kirim} noValidate className="flex flex-wrap items-start gap-2">
            <Isian
                id="email"
                type="email"
                label="Email"
                value={data.email}
                galat={errors.email}
                onChange={(v) => setData('email', v)}
                maxLength={254}
                autoFocus
                className="w-full sm:w-auto sm:flex-1"
            />
            <Button type="submit" variant="outline" disabled={processing} className="h-11 sm:mt-7">
                {processing ? 'Menyimpan…' : 'Simpan'}
            </Button>
            <Button type="button" variant="ghost" className="h-11 sm:mt-7" onClick={() => setTerbuka(false)}>
                Batal
            </Button>
        </form>
    );
}
