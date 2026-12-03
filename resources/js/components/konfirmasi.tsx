import { AlertDialog } from 'radix-ui';
import { useState, type ComponentProps, type ReactNode } from 'react';

import { Button } from '@/components/ui/button';

type Props = {
    pemicu: ReactNode;
    judul: string;
    /** Akibat aksi ini, dalam kalimat yang bisa dipahami sebelum memutuskan. */
    akibat: ReactNode;
    lanjut: string;
    onLanjut: () => void;
    disabled?: boolean;
    className?: string;
    /** Rupa tombol pemicu. */
    variant?: ComponentProps<typeof Button>['variant'];
};

/** Tombol yang meminta konfirmasi sebelum menjalankan aksinya. Fokus awal ada di "Batal". */
export function Konfirmasi({ pemicu, judul, akibat, lanjut, onLanjut, disabled, className, variant = 'outline' }: Props) {
    const [buka, setBuka] = useState(false);

    return (
        <AlertDialog.Root open={buka} onOpenChange={setBuka}>
            <AlertDialog.Trigger asChild>
                <Button type="button" variant={variant} disabled={disabled} className={className}>
                    {pemicu}
                </Button>
            </AlertDialog.Trigger>
            <AlertDialog.Portal>
                <AlertDialog.Overlay className="fixed inset-0 z-20 bg-black/50" />
                <AlertDialog.Content className="bg-card fixed top-1/2 left-1/2 z-30 w-[min(28rem,calc(100%-2rem))] -translate-x-1/2 -translate-y-1/2 space-y-3 rounded-xl p-5 shadow-lg">
                    <AlertDialog.Title className="text-lg font-bold">{judul}</AlertDialog.Title>
                    <AlertDialog.Description>{akibat}</AlertDialog.Description>
                    <div className="flex flex-wrap justify-end gap-2 pt-2">
                        <AlertDialog.Cancel asChild>
                            <Button type="button" variant="outline">
                                Batal
                            </Button>
                        </AlertDialog.Cancel>
                        <AlertDialog.Action asChild>
                            <Button type="button" onClick={onLanjut} className="bg-bahaya-foreground hover:bg-bahaya-foreground/90 text-white">
                                {lanjut}
                            </Button>
                        </AlertDialog.Action>
                    </div>
                </AlertDialog.Content>
            </AlertDialog.Portal>
        </AlertDialog.Root>
    );
}
