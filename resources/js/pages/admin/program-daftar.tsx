import { Head, Link } from '@inertiajs/react';

import FormProgram from '@/components/form-program';
import { Card, CardContent } from '@/components/ui/card';
import LayoutAdmin from '@/layouts/layout-admin';

type Props = { daftar: { id: number; nama: string; tanggalBerangkat: string; status: string }[] };

export default function ProgramDaftar({ daftar }: Props) {
    return (
        <LayoutAdmin>
            <Head title="Program" />

            <div className="max-w-xl space-y-4">
                <h1 className="text-2xl font-bold">Program</h1>
                {daftar.length === 0 ? (
                    <p>Belum ada program.</p>
                ) : (
                    <Card>
                        <CardContent>
                            <ul className="divide-y">
                                {daftar.map((program) => (
                                    <li key={program.id} className="py-2">
                                        <Link href={`/admin/program/${program.id}`} className="text-primary flex min-h-11 items-center font-semibold underline">
                                            {program.nama}
                                        </Link>
                                        <span className="text-muted-foreground text-sm">
                                            <strong>{program.status}</strong> · berangkat {program.tanggalBerangkat}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </CardContent>
                    </Card>
                )}

                <h2 className="text-lg font-bold">Buat program</h2>
                <Card>
                    <CardContent>
                        <FormProgram />
                    </CardContent>
                </Card>
            </div>
        </LayoutAdmin>
    );
}
