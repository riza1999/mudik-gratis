import { cva, type VariantProps } from 'class-variance-authority';
import { Slot } from 'radix-ui';
import type { ComponentProps } from 'react';

import { cn } from '@/lib/utils';

// Tinggi minimal 44px supaya mudah disentuh.
const buttonVariants = cva(
    'inline-flex min-h-11 items-center justify-center gap-2 rounded-md px-5 py-2 text-base font-semibold transition-colors disabled:pointer-events-none disabled:opacity-50 [&_svg]:size-5 [&_svg]:shrink-0',
    {
        variants: {
            variant: {
                default: 'bg-primary text-primary-foreground hover:bg-primary/90',
                /** Satu aksi utama per halaman. */
                aksi: 'bg-aksi text-aksi-foreground hover:bg-aksi/85',
                outline: 'border border-primary bg-card text-primary hover:bg-accent',
            },
        },
        defaultVariants: { variant: 'default' },
    },
);

export function Button({
    className,
    variant,
    asChild = false,
    ...props
}: ComponentProps<'button'> & VariantProps<typeof buttonVariants> & { asChild?: boolean }) {
    const Comp = asChild ? Slot.Root : 'button';

    return <Comp data-slot="button" className={cn(buttonVariants({ variant }), className)} {...props} />;
}
