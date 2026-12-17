import { toast } from 'sonner';
import { rotas } from '@/lib/rotas';

/** Link que a pessoa manda para os amigos: abre o convite para seguir quem mandou. */
export function linkDeConvite(publicId: string, origem: string): string {
    return `${origem.replace(/\/$/, '')}${rotas.convite(publicId)}`;
}

export function textoDoConvite(): string {
    return 'Me segue no app para a gente ver aonde o outro vai e combinar o rolê:';
}

/** Abre o compartilhar do celular (WhatsApp, Instagram...) ou, sem ele, copia o link. */
export async function compartilharConvite(publicId: string): Promise<void> {
    const url = linkDeConvite(publicId, window.location.origin);
    const texto = textoDoConvite();

    if (typeof navigator.share === 'function') {
        await navigator
            .share({ title: 'Convite', text: texto, url })
            .catch(() => undefined);

        return;
    }

    await navigator.clipboard
        .writeText(`${texto} ${url}`)
        .then(() => toast.success('Link copiado'))
        .catch(() => toast.error('Não deu para copiar o link.'));
}
