import { Head, useForm } from '@inertiajs/react';
import { CircleX, LogIn } from 'lucide-react';
import type { FormEvent } from 'react';

import { Alert } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import LayoutPublik from '@/layouts/layout-publik';

const ISIAN = 'border-input bg-card min-h-11 w-full rounded-md border px-3 text-lg';

export default function Masuk() {
    const { data, setData, post, processing, errors, reset } = useForm({ username: '', password: '' });

    function kirim(e: FormEvent) {
        e.preventDefault();
        post('/login', { onError: () => reset('password') });
    }

    return (
        <LayoutPublik>
            <Head title="Masuk" />

            <div className="mx-auto max-w-sm space-y-5">
                <h1 className="text-2xl font-bold">Masuk petugas</h1>

                {errors.username && (
                    <Alert variant="bahaya" role="alert" id="galat-masuk">
                        <CircleX aria-hidden />
                        <p className="font-semibold">{errors.username}</p>
                    </Alert>
                )}

                <Card>
                    <CardContent>
                        <form onSubmit={kirim} className="space-y-4">
                            <div className="space-y-1">
                                <label htmlFor="username" className="block font-semibold">
                                    Username
                                </label>
                                <input
                                    id="username"
                                    value={data.username}
                                    onChange={(e) => setData('username', e.target.value)}
                                    required
                                    autoFocus
                                    autoComplete="username"
                                    autoCapitalize="none"
                                    spellCheck={false}
                                    aria-invalid={!!errors.username}
                                    aria-describedby={errors.username ? 'galat-masuk' : undefined}
                                    className={ISIAN}
                                />
                            </div>
                            <div className="space-y-1">
                                <label htmlFor="password" className="block font-semibold">
                                    Kata sandi
                                </label>
                                <input
                                    id="password"
                                    type="password"
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    required
                                    autoComplete="current-password"
                                    className={ISIAN}
                                />
                            </div>
                            <Button type="submit" variant="aksi" disabled={processing} className="w-full">
                                <LogIn aria-hidden />
                                {processing ? 'Memeriksa…' : 'Masuk'}
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </LayoutPublik>
    );
}
