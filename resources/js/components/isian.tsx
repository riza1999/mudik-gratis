import type { ComponentProps } from 'react';

import { cn } from '@/lib/utils';

export const ISIAN = 'border-input bg-card min-h-11 w-full rounded-md border px-3 text-lg';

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
            <label htmlFor={id} className="block font-semibold">
                {label}
            </label>
            <input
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
