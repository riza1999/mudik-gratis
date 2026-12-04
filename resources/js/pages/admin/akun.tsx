import { Head, useForm } from '@inertiajs/react';
import { ChevronDownIcon } from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { Galat, Isian, ISIAN, LABEL } from '@/components/isian';
import { Konfirmasi } from '@/components/konfirmasi';
import { BADAN, BARIS, JUDUL_BARIS, KEPALA, SEL, TABEL } from '@/components/tabel-kartu';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import LayoutAdmin from '@/layouts/layout-admin';

type Akun = { id: number; nama: string; username: string; peran: string; peranNilai: string; aktif: boolean; dibuat: string | null; loginTerakhir: string | null };
type Props = { daftarAkun: Akun[]; pilihanPeran: { nilai: string; label: string }[] };
type Aksi = 'detail' | 'sandi' | 'peran' | 'nonaktif';

const ISI_DIALOG = 'bg-card rounded-xl p-5 sm:max-w-md';

function PilihanPeran({ id, nilai, galat, onChange, pilihanPeran }: Pick<Props, 'pilihanPeran'> & { id: string; nilai: string; galat?: string; onChange: (nilai: string) => void }) {
    return (
        <div className="space-y-1">
            <Label htmlFor={id} className={LABEL}>
                Peran
            </Label>
            <NativeSelect id={id} value={nilai} onChange={(e) => onChange(e.target.value)} aria-invalid={!!galat} aria-describedby={galat ? `galat-${id}` : undefined} className={ISIAN}>
                {pilihanPeran.map((p) => (
                    <option key={p.nilai} value={p.nilai}>
                        {p.label}
                    </option>
                ))}
            </NativeSelect>
            <Galat id={`galat-${id}`} pesan={galat} />
        </div>
    );
}

function Detail({ akun }: { akun: Akun }) {
    const isi = [
        ['Nama', akun.nama],
        ['Username', akun.username],
        ['Peran', akun.peran],
        ['Status', akun.aktif ? 'Aktif' : 'Nonaktif'],
        ['Dibuat (WIB)', akun.dibuat ?? '-'],
        ['Login terakhir (WIB)', akun.loginTerakhir ?? 'Belum pernah'],
    ];

    return (
        <DialogContent className={ISI_DIALOG} aria-describedby={undefined}>
            <DialogTitle>Detail akun {akun.username}</DialogTitle>
            <dl className="space-y-2">
                {isi.map(([judul, nilai]) => (
                    <div key={judul} className="flex justify-between gap-3">
                        <dt className="text-muted-foreground">{judul}</dt>
                        <dd className="text-right font-semibold break-all">{nilai}</dd>
                    </div>
                ))}
            </dl>
        </DialogContent>
    );
}

function GantiSandi({ akun, onSelesai }: { akun: Akun; onSelesai: () => void }) {
    const { data, setData, put, processing, errors } = useForm({ password: '' });

    function kirim(e: FormEvent) {
        e.preventDefault();
        put(`/admin/akun/${akun.id}/password`, { preserveScroll: true, onSuccess: onSelesai });
    }

    return (
        <DialogContent className={ISI_DIALOG} aria-describedby={undefined}>
            <DialogTitle>Ganti kata sandi {akun.username}</DialogTitle>
            <form onSubmit={kirim} className="space-y-3">
                <Isian
                    id="sandi-baru"
                    label="Kata sandi baru"
                    type="password"
                    autoComplete="new-password"
                    minLength={8}
                    required
                    value={data.password}
                    galat={errors.password}
                    onChange={(v) => setData('password', v)}
                />
                <Button type="submit" variant="aksi" disabled={processing}>
                    {processing ? 'Mengganti…' : 'Ganti kata sandi'}
                </Button>
            </form>
        </DialogContent>
    );
}

function UbahPeran({ akun, pilihanPeran, onSelesai }: Pick<Props, 'pilihanPeran'> & { akun: Akun; onSelesai: () => void }) {
    const { data, setData, patch, processing, errors } = useForm({ peran: akun.peranNilai });

    function kirim(e: FormEvent) {
        e.preventDefault();
        patch(`/admin/akun/${akun.id}/peran`, { preserveScroll: true, onSuccess: onSelesai });
    }

    return (
        <DialogContent className={ISI_DIALOG}>
            <DialogTitle>Ubah peran {akun.username}</DialogTitle>
            <DialogDescription className="text-foreground text-base">
                Peran baru berlaku di tindakan berikutnya. Kalau {akun.nama} sedang masuk, halaman peran lamanya tidak bisa dibuka lagi.
            </DialogDescription>
            <form onSubmit={kirim} className="space-y-3">
                <PilihanPeran id="peran-baru" nilai={data.peran} galat={errors.peran} onChange={(v) => setData('peran', v)} pilihanPeran={pilihanPeran} />
                <Button type="submit" variant="aksi" disabled={processing || data.peran === akun.peranNilai}>
                    {processing ? 'Menyimpan…' : 'Simpan peran'}
                </Button>
            </form>
        </DialogContent>
    );
}

function BarisAkun({ akun, pilihanPeran }: Pick<Props, 'pilihanPeran'> & { akun: Akun }) {
    const [aksi, setAksi] = useState<Aksi | null>(null);
    const status = useForm({});
    const tutup = () => setAksi(null);

    function ubahAktif(aktif: boolean) {
        status.transform(() => ({ aktif }));
        status.patch(`/admin/akun/${akun.id}/aktif`, { preserveScroll: true });
    }

    return (
        <TableRow role="row" className={BARIS}>
            <TableHead role="rowheader" scope="row" className={JUDUL_BARIS}>
                {akun.nama}
            </TableHead>
            <TableCell role="cell" data-label="Username" className={SEL}>
                {akun.username}
            </TableCell>
            <TableCell role="cell" data-label="Peran" className={SEL}>
                {akun.peran}
            </TableCell>
            <TableCell role="cell" data-label="Status" className={SEL}>
                {akun.aktif ? 'Aktif' : 'Nonaktif'}
            </TableCell>
            <TableCell role="cell" data-label="Aksi" className={SEL}>
                {/* modal={false}: menu yang membuka dialog tidak meninggalkan halaman terkunci. */}
                <DropdownMenu modal={false}>
                    <DropdownMenuTrigger asChild>
                        <Button type="button" variant="outline" disabled={status.processing} aria-label={`Aksi untuk ${akun.username}`}>
                            Aksi
                            <ChevronDownIcon />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        <DropdownMenuItem className="min-h-11" onSelect={() => setAksi('detail')}>
                            Lihat detail
                        </DropdownMenuItem>
                        <DropdownMenuItem className="min-h-11" onSelect={() => setAksi('sandi')}>
                            Ganti kata sandi
                        </DropdownMenuItem>
                        <DropdownMenuItem className="min-h-11" onSelect={() => setAksi('peran')}>
                            Ubah peran
                        </DropdownMenuItem>
                        <DropdownMenuItem className="min-h-11" onSelect={() => (akun.aktif ? setAksi('nonaktif') : ubahAktif(true))}>
                            {akun.aktif ? 'Nonaktifkan' : 'Aktifkan'}
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>

                <Dialog open={aksi === 'detail' || aksi === 'sandi' || aksi === 'peran'} onOpenChange={(buka) => !buka && tutup()}>
                    {aksi === 'detail' && <Detail akun={akun} />}
                    {aksi === 'sandi' && <GantiSandi akun={akun} onSelesai={tutup} />}
                    {aksi === 'peran' && <UbahPeran akun={akun} pilihanPeran={pilihanPeran} onSelesai={tutup} />}
                </Dialog>
                <Konfirmasi
                    buka={aksi === 'nonaktif'}
                    onBuka={(buka) => !buka && tutup()}
                    judul={`Nonaktifkan akun ${akun.username}?`}
                    akibat={`${akun.nama} tidak bisa masuk lagi sampai akunnya diaktifkan kembali. Kalau sedang masuk, ia dikeluarkan pada tindakan berikutnya.`}
                    lanjut="Nonaktifkan akun"
                    onLanjut={() => ubahAktif(false)}
                />
            </TableCell>
        </TableRow>
    );
}

function BuatAkun({ pilihanPeran, onSelesai }: Pick<Props, 'pilihanPeran'> & { onSelesai: () => void }) {
    const { data, setData, post, processing, errors } = useForm({ name: '', username: '', peran: pilihanPeran[0].nilai, password: '' });

    function kirim(e: FormEvent) {
        e.preventDefault();
        post('/admin/akun', { preserveScroll: 'errors', onSuccess: onSelesai });
    }

    return (
        <form onSubmit={kirim} className="space-y-3">
            <Isian id="name" label="Nama" value={data.name} galat={errors.name} onChange={(v) => setData('name', v)} required maxLength={100} />
            <Isian id="username" label="Username" value={data.username} galat={errors.username} onChange={(v) => setData('username', v)} required maxLength={50} autoComplete="off" />
            <PilihanPeran id="peran" nilai={data.peran} galat={errors.peran} onChange={(v) => setData('peran', v)} pilihanPeran={pilihanPeran} />
            <Isian
                id="password"
                label="Kata sandi"
                type="password"
                autoComplete="new-password"
                minLength={8}
                required
                value={data.password}
                galat={errors.password}
                onChange={(v) => setData('password', v)}
            />
            <Button type="submit" variant="aksi" disabled={processing}>
                {processing ? 'Membuat…' : 'Buat akun'}
            </Button>
        </form>
    );
}

export default function HalamanAkun({ daftarAkun, pilihanPeran }: Props) {
    const [buat, setBuat] = useState(false);

    return (
        <LayoutAdmin>
            <Head title="Akun petugas" />

            <div className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-2xl font-bold">Akun verifikator dan petugas check-in</h1>
                    <Dialog open={buat} onOpenChange={setBuat}>
                        <DialogTrigger asChild>
                            <Button type="button" variant="aksi">
                                Buat akun
                            </Button>
                        </DialogTrigger>
                        {/* max-h: formulir tetap bisa digulir di layar pendek. */}
                        <DialogContent className={`${ISI_DIALOG} max-h-[90dvh] overflow-y-auto`} aria-describedby={undefined}>
                            <DialogTitle>Buat akun</DialogTitle>
                            <BuatAkun pilihanPeran={pilihanPeran} onSelesai={() => setBuat(false)} />
                        </DialogContent>
                    </Dialog>
                </div>

                {daftarAkun.length === 0 ? (
                    <p>Belum ada akun verifikator atau petugas check-in.</p>
                ) : (
                    <div className="lg:bg-card lg:overflow-x-auto lg:rounded-xl lg:border">
                        <Table role="table" className={TABEL}>
                            <TableHeader role="rowgroup" className={KEPALA}>
                                <TableRow role="row">
                                    {['Nama', 'Username', 'Peran', 'Status', 'Aksi'].map((judul) => (
                                        <TableHead key={judul} role="columnheader" scope="col" className="h-auto px-3 py-2">
                                            {judul}
                                        </TableHead>
                                    ))}
                                </TableRow>
                            </TableHeader>
                            <TableBody role="rowgroup" className={BADAN}>
                                {daftarAkun.map((akun) => (
                                    <BarisAkun key={akun.id} akun={akun} pilihanPeran={pilihanPeran} />
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                )}
            </div>
        </LayoutAdmin>
    );
}
