import { Share2, UserRound, X } from 'lucide-react';
import { useLocation, useNavigate } from 'react-router';
import { Botao } from '@/components/botao';
import { estadoDoCardSocial } from '@/lib/card-social';
import { usePerfil, useSeguindo } from '@/lib/consultas';
import { compartilharConvite } from '@/lib/convite';
import { useCardSocialFechado } from '@/lib/preferencias';
import { rotas } from '@/lib/rotas';
import { useToken } from '@/lib/sessao';
import { vibrar } from '@/lib/utils';

const TEXTOS = {
    entrar: {
        titulo: 'Veja quais amigos vão em cada rolê',
        texto: 'Entre para confirmar presença e saber quem você conhece em cada lugar.',
    },
    convidar: {
        titulo: 'Chame seus amigos para ver aonde eles vão',
        texto: 'Quem abrir o seu convite segue você. Siga de volta e os rolês de vocês aparecem aqui.',
    },
} as const;

/**
 * Card no meio da agenda que mostra o lado social do app: sem login, convida para entrar; logado
 * sem seguir ninguém, convida os amigos. Com amigos, não aparece (os cards já mostram quem vai).
 * O X esconde por 7 dias. Os avatares são genéricos, nunca de pessoas reais.
 */
export function CardSocial() {
    const token = useToken();
    const location = useLocation();
    const navigate = useNavigate();
    const perfil = usePerfil();
    const seguindo = useSeguindo(token !== null);
    const [fechadoEm, fechar] = useCardSocialFechado();
    const estado = estadoDoCardSocial({
        logado: token !== null,
        seguindo: seguindo.data?.meta.total,
        fechadoEm,
    });

    if (estado === null || (estado === 'convidar' && !perfil.data)) {
        return null;
    }

    const { titulo, texto } = TEXTOS[estado];

    return (
        <aside className="relative mx-2 my-4 rounded-3xl bg-surface p-4">
            <button
                type="button"
                onClick={() => {
                    vibrar(6);
                    fechar();
                }}
                aria-label="Fechar"
                className="absolute top-1 right-1 flex size-11 items-center justify-center rounded-full text-muted active:bg-surface-2"
            >
                <X className="size-4" />
            </button>
            <span className="flex -space-x-2" aria-hidden>
                {['bg-primary', 'bg-warm', 'bg-success'].map((cor) => (
                    <span
                        key={cor}
                        className={`flex size-8 items-center justify-center rounded-full ring-2 ring-surface ${cor}`}
                    >
                        <UserRound className="size-4 text-background" />
                    </span>
                ))}
            </span>
            <h2 className="mt-3 pr-8 font-display text-lg leading-snug font-bold">
                {titulo}
            </h2>
            <p className="mt-1 text-sm text-muted">{texto}</p>
            {estado === 'entrar' ? (
                <Botao
                    className="mt-4 w-full"
                    onClick={() =>
                        void navigate(rotas.entrar(location.pathname))
                    }
                >
                    Entrar
                </Botao>
            ) : (
                <Botao
                    className="mt-4 w-full"
                    onClick={() =>
                        perfil.data &&
                        void compartilharConvite(perfil.data.public_id)
                    }
                >
                    <Share2 className="size-4" /> Convidar amigos
                </Botao>
            )}
        </aside>
    );
}
