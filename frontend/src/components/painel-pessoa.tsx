import { Ban, Flag, Instagram, UserCheck, UserPlus } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { Avatar } from '@/components/avatar';
import { Botao, Girando } from '@/components/botao';
import { Painel } from '@/components/painel';
import { PainelDenuncia } from '@/components/painel-denuncia';
import { useBloquear, usePessoa, useSeguir } from '@/lib/consultas';
import { vibrar } from '@/lib/utils';

type Props = {
    /** Pessoa aberta (ou null com o painel fechado). Nome e foto já aparecem enquanto o resto carrega. */
    pessoa: {
        public_id: string;
        nome: string;
        avatar_url: string | null;
    } | null;
    onFechar: () => void;
};

/**
 * Outra pessoa: seguir, ver o Instagram, bloquear e denunciar.
 */
export function PainelPessoa({ pessoa, onFechar }: Props) {
    const [denunciando, setDenunciando] = useState(false);
    const [confirmarBloqueio, setConfirmarBloqueio] = useState(false);
    const detalhe = usePessoa(pessoa?.public_id ?? null);
    const seguir = useSeguir(pessoa?.public_id ?? '');
    const bloquear = useBloquear();
    const dados = detalhe.data;
    const primeiroNome = pessoa?.nome.split(' ')[0] ?? '';

    const fechar = () => {
        setConfirmarBloqueio(false);
        onFechar();
    };

    const bloquearAgora = () => {
        if (!pessoa) {
            return;
        }

        bloquear.mutate(
            { publicId: pessoa.public_id, bloquear: true },
            {
                onSuccess: () => {
                    vibrar(20);
                    toast.success(`Você bloqueou ${primeiroNome}`, {
                        description:
                            'Vocês não veem mais as presenças um do outro. Dá para desfazer no seu perfil.',
                    });
                    fechar();
                },
                onError: () => toast.error('Não deu para bloquear.'),
            },
        );
    };

    return (
        <>
            <Painel
                aberto={pessoa !== null && !denunciando}
                onFechar={fechar}
                titulo={pessoa?.nome ?? ''}
            >
                {pessoa && (
                    <div>
                        <div className="flex items-center gap-4">
                            <Avatar
                                nome={pessoa.nome}
                                url={pessoa.avatar_url}
                                semente={pessoa.public_id}
                                className="size-16 text-xl"
                            />
                            <div className="min-w-0 flex-1 text-sm">
                                {detalhe.isPending ? (
                                    <Girando className="text-muted" />
                                ) : detalhe.isError ? (
                                    <p className="text-muted">
                                        Este perfil não está disponível.
                                    </p>
                                ) : (
                                    <>
                                        {dados?.bio && <p>{dados.bio}</p>}
                                        {dados?.segue_voce && (
                                            <p className="mt-1 text-muted">
                                                Segue você
                                            </p>
                                        )}
                                    </>
                                )}
                            </div>
                        </div>

                        {dados && (
                            <div className="mt-5 flex gap-2">
                                <Botao
                                    className="flex-1"
                                    variante={
                                        dados.voce_segue
                                            ? 'secundario'
                                            : 'primario'
                                    }
                                    onClick={() => {
                                        vibrar(10);
                                        seguir.mutate(!dados.voce_segue);
                                    }}
                                >
                                    {dados.voce_segue ? (
                                        <>
                                            <UserCheck className="size-5" />{' '}
                                            Seguindo
                                        </>
                                    ) : (
                                        <>
                                            <UserPlus className="size-5" />{' '}
                                            Seguir
                                        </>
                                    )}
                                </Botao>
                                {dados.instagram && (
                                    <a
                                        href={`https://instagram.com/${dados.instagram}`}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl bg-surface-2 px-4 text-sm font-semibold active:bg-border"
                                    >
                                        <Instagram className="size-5" />{' '}
                                        Instagram
                                    </a>
                                )}
                            </div>
                        )}

                        {dados && !dados.voce_segue && (
                            <p className="mt-3 text-xs text-muted">
                                Ao seguir, {primeiroNome} passa a ver as
                                presenças que você deixou para “quem eu sigo”.
                            </p>
                        )}

                        <div className="mt-6 border-t border-border pt-3">
                            {confirmarBloqueio ? (
                                <div className="rounded-2xl bg-background p-4">
                                    <p className="text-sm">
                                        Bloquear {primeiroNome}? Vocês deixam de
                                        se seguir e não veem mais as presenças
                                        um do outro. {primeiroNome} não recebe
                                        aviso.
                                    </p>
                                    <div className="mt-3 flex gap-2">
                                        <Botao
                                            variante="fantasma"
                                            className="flex-1"
                                            onClick={() =>
                                                setConfirmarBloqueio(false)
                                            }
                                        >
                                            Cancelar
                                        </Botao>
                                        <Botao
                                            className="flex-1 bg-danger shadow-danger/40"
                                            carregando={bloquear.isPending}
                                            onClick={bloquearAgora}
                                        >
                                            Bloquear
                                        </Botao>
                                    </div>
                                </div>
                            ) : (
                                <>
                                    <Acao
                                        icone={Ban}
                                        onClick={() =>
                                            setConfirmarBloqueio(true)
                                        }
                                    >
                                        Bloquear
                                    </Acao>
                                    <Acao
                                        icone={Flag}
                                        onClick={() => setDenunciando(true)}
                                    >
                                        Denunciar
                                    </Acao>
                                </>
                            )}
                        </div>
                    </div>
                )}
            </Painel>

            {pessoa && (
                <PainelDenuncia
                    tipo="user"
                    alvo={pessoa.public_id}
                    nome={primeiroNome}
                    aberto={denunciando}
                    onFechar={() => setDenunciando(false)}
                />
            )}
        </>
    );
}

function Acao({
    icone: Icone,
    onClick,
    children,
}: {
    icone: typeof Ban;
    onClick: () => void;
    children: string;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            className="flex min-h-12 w-full items-center gap-3 rounded-xl px-1 text-left font-medium text-danger active:bg-surface-2"
        >
            <Icone className="size-5" /> {children}
        </button>
    );
}
