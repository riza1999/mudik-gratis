import { useState, type ComponentProps, type ReactNode } from 'react';

import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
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
        <AlertDialog open={buka} onOpenChange={setBuka}>
            <AlertDialogTrigger asChild>
                <Button type="button" variant={variant} disabled={disabled} className={className}>
                    {pemicu}
                </Button>
            </AlertDialogTrigger>
            <AlertDialogContent className="bg-card gap-3 rounded-xl p-5 data-[size=default]:sm:max-w-md">
                <AlertDialogTitle className="font-bold">{judul}</AlertDialogTitle>
                <AlertDialogDescription className="text-foreground text-base">{akibat}</AlertDialogDescription>
                <AlertDialogFooter className="pt-2">
                    <AlertDialogCancel>Batal</AlertDialogCancel>
                    <AlertDialogAction onClick={onLanjut} className="bg-bahaya-foreground hover:bg-bahaya-foreground/90 text-white">
                        {lanjut}
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    );
}
