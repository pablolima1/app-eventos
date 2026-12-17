import { CalendarDays, UserCheck, UserPlus, UserX } from 'lucide-react';
import { Link, useParams } from 'react-router';
import { toast } from 'sonner';
import { Avatar } from '@/components/avatar';
import { Botao, Girando } from '@/components/botao';
import { BotaoConvidar } from '@/components/botao-convidar';
import { EstadoVazio } from '@/components/estado-vazio';
import { useConvite, usePerfil, usePessoa, useSeguir } from '@/lib/consultas';
import { rotas } from '@/lib/rotas';
import { useToken } from '@/lib/sessao';
import { vibrar } from '@/lib/utils';

/**
 * Link de convite: mostra quem chamou e deixa seguir. Sem login, leva para entrar e volta para cá.
 */
export default function ConvitePage() {
    const { publicId = '' } = useParams();
    const token = useToken();
    const convite = useConvite(publicId);
    const perfil = usePerfil();

    if (convite.isPending || (token !== null && perfil.isPending)) {
        return (
            <div className="flex justify-center py-24">
                <Girando className="text-muted" />
            </div>
        );
    }

    if (!convite.data) {
        return <ConviteIndisponivel />;
    }

    const { primeiro_nome: nome } = convite.data;

    return (
        <div className="mx-auto flex min-h-svh max-w-lg flex-col px-5 pt-safe pb-safe">
            <div className="flex flex-1 flex-col items-center justify-center py-10 text-center">
                <Avatar
                    nome={nome}
                    url={convite.data.avatar_url}
                    semente={convite.data.public_id}
                    className="size-28 text-4xl"
                />

                {perfil.data?.public_id === publicId ? (
                    <>
                        <h1 className="mt-6 font-display text-3xl font-extrabold tracking-tight">
                            Este é o seu convite
                        </h1>
                        <p className="mt-3 max-w-xs text-muted">
                            Mande este link para os amigos. Quem abrir pode
                            seguir você aqui no app.
                        </p>
                        <div className="mt-8">
                            <BotaoConvidar />
                        </div>
                    </>
                ) : (
                    <>
                        <h1 className="mt-6 font-display text-3xl font-extrabold tracking-tight">
                            {nome} chamou você
                        </h1>
                        <p className="mt-3 max-w-xs text-muted">
                            Siga {nome} para ver aonde vocês vão e combinar o
                            rolê.
                        </p>
                        {token === null ? (
                            <Link
                                to={rotas.entrar(rotas.convite(publicId))}
                                className="mt-8 inline-flex min-h-14 w-full items-center justify-center gap-2 rounded-2xl bg-primary px-6 font-semibold text-primary-foreground"
                            >
                                <UserPlus className="size-5" /> Entrar e seguir{' '}
                                {nome}
                            </Link>
                        ) : (
                            <Seguir publicId={publicId} nome={nome} />
                        )}
                    </>
                )}
            </div>

            <Link
                to={rotas.agenda}
                className="mb-4 inline-flex min-h-11 items-center justify-center gap-2 text-sm font-semibold text-muted"
            >
                <CalendarDays className="size-4" /> Ver a agenda
            </Link>
        </div>
    );
}

/** Logado: segue quem convidou. Com bloqueio entre os dois, o convite "não existe". */
function Seguir({ publicId, nome }: { publicId: string; nome: string }) {
    const pessoa = usePessoa(publicId);
    const seguir = useSeguir(publicId);

    if (pessoa.isPending) {
        return <Girando className="mt-8 text-muted" />;
    }

    if (!pessoa.data) {
        return (
            <p className="mt-8 text-sm text-muted">
                Este convite não está disponível.
            </p>
        );
    }

    if (pessoa.data.voce_segue) {
        return (
            <div className="mt-8 w-full rounded-2xl bg-surface p-4">
                <p className="flex items-center justify-center gap-2 font-semibold">
                    <UserCheck className="size-5 text-primary" />
                    {pessoa.data.segue_voce
                        ? `Você e ${nome} são amigos`
                        : `Você segue ${nome}`}
                </p>
                {!pessoa.data.segue_voce && (
                    <p className="mt-2 text-sm text-muted">
                        Quando {nome} seguir você de volta, vocês viram amigos.
                    </p>
                )}
            </div>
        );
    }

    return (
        <Botao
            tamanho="lg"
            className="mt-8 w-full"
            carregando={seguir.isPending}
            onClick={() => {
                vibrar(15);
                seguir.mutate(true, {
                    onError: () =>
                        toast.error('Não deu para seguir. Tente de novo.'),
                });
            }}
        >
            <UserPlus className="size-5" /> Seguir {nome}
        </Botao>
    );
}

function ConviteIndisponivel() {
    return (
        <div className="pt-safe">
            <EstadoVazio
                icone={UserX}
                titulo="Convite não encontrado"
                texto="O link pode estar incompleto, ou a conta não está mais ativa."
            >
                <Link
                    to={rotas.agenda}
                    className="rounded-2xl bg-primary px-6 py-3.5 font-semibold text-primary-foreground"
                >
                    Ver a agenda
                </Link>
            </EstadoVazio>
        </div>
    );
}
