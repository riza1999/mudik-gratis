import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';
import type { FormEvent } from 'react';

import { ISIAN, LABEL } from '@/components/isian';
import { Konfirmasi } from '@/components/konfirmasi';
import { Alert } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import LayoutAdmin from '@/layouts/layout-admin';

type Pendaftaran = { kode: string; nama: string; kursi: number; penumpang: number };
type Bis = { id: number; nomor: string; kapasitas: number; terisi: number; pendaftaran: Pendaftaran[] };
type Props = {
    rute: { id: number; nama: string };
    pembagian: { dibuatPada: string; diumumkanPada: string | null } | null;
    daftarBis: Bis[];
    tidakMuat: Pendaftaran[];
    pesanBlokir: string | null;
    pesanBlokirUmumkan: string | null;
};

type PilihanBis = Pick<Bis, 'id' | 'nomor' | 'kapasitas' | 'terisi'>[];

function Pindah({ pendaftaran, bisKini, pilihan }: { pendaftaran: Pendaftaran; bisKini: number | null; pilihan: PilihanBis }) {
    const { data, setData, put, processing } = useForm<{ bis_id: number | '' }>({ bis_id: bisKini ?? pilihan[0]?.id ?? '' });

    function kirim(e: FormEvent) {
        e.preventDefault();
        put(`/admin/pendaftaran/${pendaftaran.kode}/bis`);
    }

    return (
        <form onSubmit={kirim} className="flex flex-wrap items-end gap-2">
                <Label className={`${LABEL} text-sm`}>
                    {bisKini ? 'Pindah ke bis' : 'Tempatkan di bis'}
                    <NativeSelect value={data.bis_id} onChange={(e) => setData('bis_id', Number(e.target.value))} className={ISIAN}>
                        {pilihan.map((bis) => (
                            <option key={bis.id} value={bis.id}>
                                {bis.nomor} (sisa {Math.max(0, bis.kapasitas - bis.terisi)})
                            </option>
                        ))}
                    </NativeSelect>
                </Label>
                <Button type="submit" variant="outline" disabled={processing || data.bis_id === bisKini || pilihan.length === 0} aria-label={`Pindahkan ${pendaftaran.kode}`}>
                    {processing ? 'Memindahkan…' : 'Pindahkan'}
                </Button>
        </form>
    );
}

// Tautan biasa: berkas diunduh browser. Selama masih draf, isinya manifest sementara.
function UnduhSementara({ url, apa }: { url: string; apa: string }) {
    return (
        <p className="flex flex-wrap gap-2">
            <Button asChild variant="outline">
                <a href={`${url}/pdf`}>PDF sementara {apa}</a>
            </Button>
            <Button asChild variant="outline">
                <a href={`${url}/xlsx`}>Excel sementara {apa}</a>
            </Button>
        </p>
    );
}

function DaftarPendaftaran({ daftar, bisKini, pilihan }: { daftar: Pendaftaran[]; bisKini: number | null; pilihan: PilihanBis | null }) {
    if (daftar.length === 0) return <p>Kosong.</p>;

    return (
        <ol className="divide-y">
            {daftar.map((p) => (
                // key ikut bisKini: pilihan bis kembali ke tempatnya setelah penempatan berubah.
                <li key={`${p.kode}-${bisKini}`} className="flex flex-wrap items-end justify-between gap-3 py-3">
                    <div>
                        <p>
                            <Link href={`/admin/pendaftaran/${p.kode}`} className="text-primary inline-flex min-h-11 items-center font-mono font-semibold underline">
                                {p.kode}
                            </Link>{' '}
                            · {p.nama}
                        </p>
                        <p className="text-muted-foreground text-sm">
                            {p.kursi} kursi · {p.penumpang} penumpang
                        </p>
                    </div>
                    {pilihan && <Pindah pendaftaran={p} bisKini={bisKini} pilihan={pilihan} />}
                </li>
            ))}
        </ol>
    );
}

export default function Pembagian({ rute, pembagian, daftarBis, tidakMuat, pesanBlokir, pesanBlokirUmumkan }: Props) {
    // Galat tampil di atas halaman: kartu atau baris yang tombolnya ditekan bisa hilang setelah dimuat ulang.
    const galat = usePage().props.errors.pembagian;
    const buat = useForm({});
    const umumkan = useForm({});

    const diumumkan = pembagian?.diumumkanPada ?? null;
    const url = `/admin/pembagian/${rute.id}`;
    const jalankanBuat = () => buat.post(url);
    // Tanpa daftar pilihan, formulir pindah tidak tampil.
    const pilihan = diumumkan ? null : daftarBis;

    return (
        <LayoutAdmin>
            <Head title={`Pembagian ${rute.nama}`} />

            <div className="max-w-3xl space-y-4">
                <Link href="/admin/pembagian" className="text-primary inline-flex min-h-11 items-center font-semibold underline">
                    ← Pembagian bis
                </Link>
                <h1 className="text-2xl font-bold">Pembagian bis Palangkaraya → {rute.nama}</h1>

                {galat && (
                    <Alert variant="bahaya" role="alert">
                        <TriangleAlert aria-hidden />
                        <p className="font-semibold">{galat}</p>
                    </Alert>
                )}

                {diumumkan ? (
                    <>
                        <Alert variant="berhasil">
                            <p>
                                <strong>Diumumkan {diumumkan} WIB.</strong> Nomor bis tampil di halaman status pendaftar; penempatan yang sudah diumumkan tidak bisa diubah lagi.
                            </p>
                        </Alert>
                        <Button asChild variant="aksi">
                            <Link href={`/admin/manifest/${rute.id}`}>Lihat dan unduh manifest</Link>
                        </Button>
                    </>
                ) : (
                    <Card>
                        <CardContent className="space-y-3">
                            <p>
                                {pembagian ? `Draf dibuat ${pembagian.dibuatPada} WIB.` : 'Belum ada pembagian untuk rute ini.'} Keluarga terbesar ditempatkan lebih dulu; satu pendaftaran tidak pernah
                                dipecah.
                            </p>
                            {pesanBlokir && pesanBlokir !== galat && (
                                <Alert variant="peringatan">
                                    <TriangleAlert aria-hidden />
                                    <p>{pesanBlokir}</p>
                                </Alert>
                            )}
                            {pembagian ? (
                                <Konfirmasi
                                    pemicu={buat.processing ? 'Membuat…' : 'Buat ulang pembagian'}
                                    judul="Buat ulang pembagian?"
                                    akibat="Penempatan sekarang, termasuk pemindahan manual, akan diganti."
                                    lanjut="Buat ulang"
                                    disabled={buat.processing || !!pesanBlokir}
                                    onLanjut={jalankanBuat}
                                />
                            ) : (
                                <Button type="button" variant="aksi" disabled={buat.processing || !!pesanBlokir} onClick={jalankanBuat}>
                                    {buat.processing ? 'Membuat…' : 'Buat pembagian'}
                                </Button>
                            )}
                        </CardContent>
                    </Card>
                )}

                {pembagian && (
                    <>
                        {!diumumkan && <UnduhSementara url={`/admin/manifest/${rute.id}`} apa="seluruh rute" />}
                        {tidakMuat.length > 0 && (
                            <Card className="border-bahaya-foreground/40">
                                <CardContent>
                                    <h2 className="text-lg font-bold">Tidak muat atau belum ditempatkan ({tidakMuat.length} pendaftaran)</h2>
                                    <p className="text-sm">
                                        Pendaftaran ini tidak muat di bis mana pun tanpa dipecah, atau diterima setelah draf dibuat. Pindahkan ke bis yang sisa kursinya cukup, atau tambah bis atau
                                        kapasitas lalu buat ulang pembagian.
                                    </p>
                                    <DaftarPendaftaran daftar={tidakMuat} bisKini={null} pilihan={pilihan} />
                                </CardContent>
                            </Card>
                        )}

                        {daftarBis.map((bis) => {
                            const lebih = bis.terisi - bis.kapasitas;

                            return (
                                <Card key={bis.id}>
                                    <CardContent className="space-y-2">
                                        <h2 className="text-lg font-bold">Bis {bis.nomor}</h2>
                                        <p>
                                            Terisi {bis.terisi} dari {bis.kapasitas} kursi, sisa {Math.max(0, -lebih)}
                                        </p>
                                        {/* Keterisian juga tertulis di atas, jadi batang ini hanya hiasan. */}
                                        <div aria-hidden className="bg-muted h-2 overflow-hidden rounded-full">
                                            <div className={lebih > 0 ? 'bg-bahaya-foreground h-full' : 'bg-primary h-full'} style={{ width: `${Math.min(100, (bis.terisi / bis.kapasitas) * 100)}%` }} />
                                        </div>
                                        {lebih > 0 && (
                                            <Alert variant="bahaya">
                                                <TriangleAlert aria-hidden />
                                                <p>
                                                    Kelebihan {lebih} kursi.{!diumumkan && ' Pindahkan pendaftaran atau buat ulang pembagian.'}
                                                </p>
                                            </Alert>
                                        )}
                                        {!diumumkan && <UnduhSementara url={`/admin/manifest/bis/${bis.id}`} apa={`bis ${bis.nomor}`} />}
                                        <DaftarPendaftaran daftar={bis.pendaftaran} bisKini={bis.id} pilihan={pilihan} />
                                    </CardContent>
                                </Card>
                            );
                        })}

                        {!diumumkan && (
                            <Card>
                                <CardContent className="space-y-3">
                                    <h2 className="text-lg font-bold">Umumkan</h2>
                                    <p className="text-sm">Setelah diumumkan, nomor bis dan QR tampil di halaman status pendaftar, dan pembagian rute ini tidak bisa dibuat ulang atau diubah.</p>
                                    {pesanBlokirUmumkan && pesanBlokirUmumkan !== galat && (
                                        <Alert variant="peringatan">
                                            <TriangleAlert aria-hidden />
                                            <p>{pesanBlokirUmumkan}</p>
                                        </Alert>
                                    )}
                                    <Konfirmasi
                                        pemicu={umumkan.processing ? 'Mengumumkan…' : 'Umumkan pembagian'}
                                        judul={`Umumkan pembagian rute ${rute.nama}?`}
                                        akibat="Nomor bis dan QR langsung tampil di halaman status pendaftar. Pembagian terkunci dan pendaftaran program ini tidak bisa dibuka lagi. Tidak bisa dibatalkan."
                                        lanjut="Umumkan"
                                        variant="aksi"
                                        disabled={umumkan.processing || !!pesanBlokirUmumkan}
                                        onLanjut={() => umumkan.post(`${url}/umumkan`)}
                                    />
                                </CardContent>
                            </Card>
                        )}
                    </>
                )}
            </div>
        </LayoutAdmin>
    );
}
