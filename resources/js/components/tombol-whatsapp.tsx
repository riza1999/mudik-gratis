import { MessageCircle } from 'lucide-react';

import { Button } from '@/components/ui/button';

/** Hanya membuka percakapan; petugas sendiri yang mengirim. */
export function TombolWhatsapp({ href }: { href: string }) {
    return (
        <Button asChild variant="aksi">
            <a href={href} target="_blank" rel="noopener noreferrer">
                <MessageCircle aria-hidden />
                Hubungi lewat WhatsApp
            </a>
        </Button>
    );
}
