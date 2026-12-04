import type { ComponentProps } from 'react';

import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

/** Penyesuaian komponen shadcn: sasaran sentuh minimal 44px dan huruf besar. */
export const ISIAN = 'bg-card h-auto min-h-11 py-1 text-lg md:text-lg';
export const LABEL = 'block text-base leading-normal font-semibold';

export function Galat({ id, pesan }: { id?: string; pesan?: string }) {
    return (
        pesan && (
            <p id={id} role="alert" className="text-bahaya-foreground font-semibold">
                {pesan}
            </p>
        )
    );
}

type Props = Omit<ComponentProps<'input'>, 'onChange'> & { id: string; label: string; galat?: string; onChange: (nilai: string) => void };

/** Isian berlabel dengan galat server tepat di bawahnya. */
export function Isian({ id, label, galat, onChange, className, ...props }: Props) {
    return (
        <div className={cn('space-y-1', className)}>
            <Label htmlFor={id} className={LABEL}>
                {label}
            </Label>
            <Input
                id={id}
                {...props}
                onChange={(e) => onChange(e.target.value)}
                aria-invalid={!!galat}
                aria-describedby={galat ? `galat-${id}` : undefined}
                className={ISIAN}
            />
            <Galat id={`galat-${id}`} pesan={galat} />
        </div>
    );
}
