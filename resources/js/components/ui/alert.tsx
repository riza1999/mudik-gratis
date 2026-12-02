import { cva, type VariantProps } from 'class-variance-authority';
import type { ComponentProps } from 'react';

import { cn } from '@/lib/utils';

const alertVariants = cva('flex items-start gap-3 rounded-lg p-4 [&_svg]:mt-0.5 [&_svg]:size-5 [&_svg]:shrink-0', {
    variants: {
        variant: {
            berhasil: 'bg-berhasil text-berhasil-foreground',
            peringatan: 'bg-peringatan text-peringatan-foreground',
            bahaya: 'bg-bahaya text-bahaya-foreground',
        },
    },
    defaultVariants: { variant: 'peringatan' },
});

export function Alert({ className, variant, ...props }: ComponentProps<'div'> & VariantProps<typeof alertVariants>) {
    return <div data-slot="alert" className={cn(alertVariants({ variant }), className)} {...props} />;
}
