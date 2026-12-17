import { ArrowLeft, Ban, UserPlus, Users } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { Navigate, useNavigate } from 'react-router';
import { toast } from 'sonner';
import { Avatar } from '@/components/avatar';
import { Botao, Girando } from '@/components/botao';
import { BotaoConvidar } from '@/components/botao-convidar';
import { EstadoVazio } from '@/components/estado-vazio';
import { PainelPessoa } from '@/components/painel-pessoa';
import {
    useBloqueados,
    useBloquear,
    useSeguidores,
    useSeguindo,
    useSeguir,
} from '@/lib/consultas';
import { vibrar } from '@/lib/utils';
import { rotas } from '@/lib/rotas';
import { useToken } from '@/lib/sessao';

/** Quem você segue. Tocar abre a pessoa (para deixar de seguir, bloquear ou denunciar). */
export function SeguindoPage() {
    const seguindo = useSeguindo();
    const [selecionada, setSelecionada] = useState<App.Data.PessoaData | null>(
        null,
    );

    return (
        <Tela
            titulo="Quem você segue"
            subtitulo="Essas pessoas veem as presenças que você deixou para “quem eu sigo”."
            carregando={seguindo.isPending}
            vazio={
                <EstadoVazio
                    icone={Users}
                    titulo="Você ainda não segue ninguém"
                    texto="Mande seu link de convite para os amigos ou toque em alguém na lista “Quem vai” de um evento."
                >
                    <BotaoConvidar />
                </EstadoVazio>
            }
            pessoas={seguindo.data?.data}
            extra={
                <PainelPessoa
                    pessoa={selecionada}
                    onFechar={() => setSelecionada(null)}
                />
            }
            linha={(pessoa) => (
                <button
                    type="button"
                    onClick={() => setSelecionada(pessoa)}
                    className="-mx-2 flex w-[calc(100%+1rem)] items-center gap-3 rounded-2xl px-2 py-3 text-left active:bg-surface"
                >
                    <Avatar
                        nome={pessoa.nome}
                        url={pessoa.avatar_url}
                        semente={pessoa.public_id}
                    />
                    <span className="min-w-0 flex-1">
                        <span className="block truncate font-semibold">
                            {pessoa.nome}
                        </span>
                        {pessoa.segue_voce && (
                            <span className="block text-sm text-muted">
                                Segue você
                            </span>
                        )}
                    </span>
                </button>
            )}
        />
    );
}

/** Quem segue você. Quem você segue de volta vira amigo (vê as presenças marcadas como “Amigos”). */
export function SeguidoresPage() {
    const seguidores = useSeguidores();
    const [selecionada, setSelecionada] = useState<App.Data.PessoaData | null>(
        null,
    );

    return (
        <Tela
            titulo="Seguidores"
            subtitulo="Siga de volta para virarem amigos e verem as presenças marcadas como “Amigos”."
            carregando={seguidores.isPending}
            vazio={
                <EstadoVazio
                    icone={Users}
                    titulo="Ninguém segue você ainda"
                    texto="Mande seu link de convite para os amigos seguirem você."
                >
                    <BotaoConvidar />
                </EstadoVazio>
            }
            pessoas={seguidores.data?.data}
            extra={
                <PainelPessoa
                    pessoa={selecionada}
                    onFechar={() => setSelecionada(null)}
                />
            }
            linha={(pessoa) => (
                <LinhaSeguidor
                    pessoa={pessoa}
                    onAbrir={() => setSelecionada(pessoa)}
                />
            )}
        />
    );
}

function LinhaSeguidor({
    pessoa,
    onAbrir,
}: {
    pessoa: App.Data.PessoaData;
    onAbrir: () => void;
}) {
    const seguir = useSeguir(pessoa.public_id);

    return (
        <div className="flex items-center gap-3 py-3">
            <button
                type="button"
                onClick={onAbrir}
                className="-ml-2 flex min-w-0 flex-1 items-center gap-3 rounded-2xl py-1 pl-2 text-left active:bg-surface"
            >
                <Avatar
                    nome={pessoa.nome}
                    url={pessoa.avatar_url}
                    semente={pessoa.public_id}
                />
                <span className="min-w-0 flex-1">
                    <span className="block truncate font-semibold">
                        {pessoa.nome}
                    </span>
                    {pessoa.voce_segue && (
                        <span className="block text-sm text-muted">
                            Vocês são amigos
                        </span>
                    )}
                </span>
            </button>
            {!pessoa.voce_segue && (
                <Botao
                    carregando={seguir.isPending}
                    onClick={() => {
                        vibrar(10);
                        seguir.mutate(true, {
                            onError: () =>
                                toast.error(
                                    'Não deu para seguir. Tente de novo.',
                                ),
                        });
                    }}
                >
                    <UserPlus className="size-4" /> Seguir de volta
                </Botao>
            )}
        </div>
    );
}

export function BloqueadosPage() {
    const bloqueados = useBloqueados();
    const desbloquear = useBloquear();

    return (
        <Tela
            titulo="Bloqueados"
            subtitulo="Vocês não veem as presenças um do outro. A pessoa não é avisada do bloqueio."
            carregando={bloqueados.isPending}
            vazio={
                <EstadoVazio
                    icone={Ban}
                    titulo="Ninguém bloqueado"
                    texto="Para bloquear, toque na pessoa na lista “Quem vai” de um evento."
                />
            }
            pessoas={bloqueados.data?.data}
            linha={(pessoa) => (
                <div className="flex items-center gap-3 py-3">
                    <Avatar
                        nome={pessoa.nome}
                        url={pessoa.avatar_url}
                        semente={pessoa.public_id}
                    />
                    <span className="min-w-0 flex-1 truncate font-semibold">
                        {pessoa.nome}
                    </span>
                    <Botao
                        variante="contorno"
                        carregando={
                            desbloquear.isPending &&
                            desbloquear.variables.publicId === pessoa.public_id
                        }
                        onClick={() =>
                            desbloquear.mutate(
                                { publicId: pessoa.public_id, bloquear: false },
                                {
                                    onSuccess: () =>
                                        toast.success(
                                            `${pessoa.nome.split(' ')[0]} foi desbloqueado`,
                                        ),
                                    onError: () =>
                                        toast.error(
                                            'Não deu para desbloquear.',
                                        ),
                                },
                            )
                        }
                    >
                        Desbloquear
                    </Botao>
                </div>
            )}
        />
    );
}

function Tela({
    titulo,
    subtitulo,
    carregando,
    vazio,
    pessoas,
    linha,
    extra,
}: {
    titulo: string;
    subtitulo: string;
    carregando: boolean;
    vazio: ReactNode;
    pessoas: App.Data.PessoaData[] | undefined;
    linha: (pessoa: App.Data.PessoaData) => ReactNode;
    extra?: ReactNode;
}) {
    const navigate = useNavigate();
    const token = useToken();

    if (token === null) {
        return <Navigate to={rotas.entrar(rotas.perfil)} replace />;
    }

    return (
        <div className="mx-auto min-h-svh max-w-lg px-5 pt-safe pb-safe">
            <button
                type="button"
                aria-label="Voltar"
                onClick={() => navigate(rotas.perfil)}
                className="mt-2 -ml-3 flex size-11 items-center justify-center rounded-full active:bg-surface"
            >
                <ArrowLeft className="size-5" />
            </button>
            <h1 className="pt-4 font-display text-3xl font-extrabold tracking-tight">
                {titulo}
            </h1>
            <p className="mt-2 mb-4 text-sm text-muted">{subtitulo}</p>

            {carregando ? (
                <div className="flex justify-center py-16">
                    <Girando className="text-muted" />
                </div>
            ) : pessoas && pessoas.length > 0 ? (
                <ul className="divide-y divide-border">
                    {pessoas.map((pessoa) => (
                        <li key={pessoa.public_id}>{linha(pessoa)}</li>
                    ))}
                </ul>
            ) : (
                vazio
            )}
            {extra}
        </div>
    );
}
