import { Share2 } from 'lucide-react';
import { Botao } from '@/components/botao';
import { usePerfil } from '@/lib/consultas';
import { compartilharConvite } from '@/lib/convite';

/** Abre o compartilhar do celular com o link de convite de quem está logado. */
export function BotaoConvidar() {
    const perfil = usePerfil();

    if (!perfil.data) {
        return null;
    }

    const publicId = perfil.data.public_id;

    return (
        <Botao onClick={() => void compartilharConvite(publicId)}>
            <Share2 className="size-4" /> Convidar amigos
        </Botao>
    );
}
