import {
    Flag,
    ArrowLeft,
    CalendarDays,
    CircleSlash,
    ChevronRight,
    Eye,
    Instagram,
    Maximize2,
    MapPin,
    Mic2,
    Navigation,
    PartyPopper,
    Share2,
    Ticket,
    TriangleAlert,
    X,
} from 'lucide-react';
import { AnimatePresence, motion, useScroll, useTransform } from 'motion/react';
import { useEffect, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { Link, useNavigate, useParams, useSearchParams } from 'react-router';
import { toast } from 'sonner';
import { ArrastarParaConfirmar } from '@/components/arrastar-para-confirmar';
import { CompartilharStory } from '@/components/compartilhar-story';
import { Avatar } from '@/components/avatar';
import { Botao, Girando } from '@/components/botao';
import { EscolhaVisibilidade } from '@/components/escolha-visibilidade';
import { EstadoVazio } from '@/components/estado-vazio';
import { CapaGerada, Imagem } from '@/components/imagem';
import { Painel } from '@/components/painel';
import { PainelDenuncia } from '@/components/painel-denuncia';
import { PainelPessoa } from '@/components/painel-pessoa';
import { BarraTermometro } from '@/components/termometro';
import { ApiError } from '@/lib/api';
import {
    registrarVisualizacao,
    useDenunciar,
    usePerfil,
    usePresenca,
    useEvento,
    useQuemVai,
} from '@/lib/consultas';
import { acontecendoAgora, diaRelativo, hora, preco } from '@/lib/formatters';
import { diaDaNoite, semana } from '@/lib/funcionamento';
import { rotas } from '@/lib/rotas';
import { useToken } from '@/lib/sessao';
import { cn, vibrar } from '@/lib/utils';
import { opcaoVisibilidade } from '@/lib/visibilidade';

export default function EventoPage() {
    const { slug = '' } = useParams();
    const consulta = useEvento(slug);

    useEffect(() => {
        if (slug) {
            registrarVisualizacao(slug);
        }
    }, [slug]);

    if (consulta.isPending) {
        return (
            <div className="mx-auto max-w-lg">
                <div className="h-[62svh] animate-pulse bg-surface" />
                <div className="space-y-3 p-5">
                    <div className="h-8 w-3/4 animate-pulse rounded bg-surface" />
                    <div className="h-4 w-1/2 animate-pulse rounded bg-surface" />
                </div>
            </div>
        );
    }

    if (consulta.isError) {
        const naoExiste =
            consulta.error instanceof ApiError && consulta.error.status === 404;

        return (
            <div className="mx-auto max-w-lg pt-safe">
                <BotaoVoltar flutuante={false} />
                <EstadoVazio
                    icone={TriangleAlert}
                    titulo={
                        naoExiste
                            ? 'Evento não encontrado'
                            : 'Não deu para abrir o evento'
                    }
                    texto={
                        naoExiste
                            ? 'Ele pode ter sido removido pelo organizador.'
                            : consulta.error.message
                    }
                >
                    {naoExiste ? (
                        <Link
                            to={rotas.agenda}
                            className="font-semibold text-primary"
                        >
                            Ver a agenda
                        </Link>
                    ) : (
                        <Botao
                            variante="secundario"
                            onClick={() => void consulta.refetch()}
                        >
                            Tentar de novo
                        </Botao>
                    )}
                </EstadoVazio>
            </div>
        );
    }

    return <Detalhe detalhe={consulta.data} />;
}

function BotaoVoltar({ flutuante = true }: { flutuante?: boolean }) {
    const navigate = useNavigate();

    return (
        <button
            type="button"
            aria-label="Voltar"
            onClick={() =>
                window.history.length > 1
                    ? navigate(-1)
                    : navigate(rotas.agenda)
            }
            className={cn(
                'flex size-11 items-center justify-center rounded-full',
                flutuante
                    ? 'bg-black/40 text-white backdrop-blur-md active:bg-black/60'
                    : 'm-2 active:bg-surface',
            )}
        >
            <ArrowLeft className="size-5" />
        </button>
    );
}

function Detalhe({ detalhe }: { detalhe: App.Data.EventoDetalheData }) {
    const { evento } = detalhe;
    const [verCapa, setVerCapa] = useState(false);
    const { scrollY } = useScroll();
    const deslocamento = useTransform(scrollY, [0, 400], [0, 120]);
    const escala = useTransform(scrollY, [-200, 0], [1.25, 1]);
    const opacidadeBarra = useTransform(scrollY, [200, 320], [0, 1]);

    const cancelado = evento.status === 'cancelado';
    // Noite de funcionamento de um bar ou restaurante (gerada pelo horário semanal do local).
    const funcionamento = evento.tipo === 'funcionamento';
    const aoVivo =
        !cancelado && acontecendoAgora(evento.inicia_em, evento.termina_em);
    const encerrado =
        !aoVivo &&
        Date.parse(evento.termina_em ?? evento.inicia_em) +
            (evento.termina_em ? 0 : 6 * 3_600_000) <
            Date.now();
    const valor = preco(evento);
    const endereco = [evento.local.logradouro, evento.local.numero]
        .filter(Boolean)
        .join(', ');

    const [compartilhando, setCompartilhando] = useState(false);

    return (
        <div className="mx-auto max-w-lg pb-[calc(7.5rem+env(safe-area-inset-bottom))]">
            {/* Barra que aparece ao rolar, com o título */}
            <motion.div
                style={{ opacity: opacidadeBarra }}
                className="pointer-events-none fixed inset-x-0 top-0 z-20 mx-auto max-w-lg border-b border-border/60 bg-background/90 pt-safe backdrop-blur-xl"
            >
                <p className="truncate px-16 py-3.5 text-center text-sm font-semibold">
                    {evento.titulo}
                </p>
            </motion.div>
            <div className="fixed inset-x-0 top-0 z-30 mx-auto flex max-w-lg justify-between p-2 pt-safe">
                <BotaoVoltar />
                <button
                    type="button"
                    aria-label="Compartilhar"
                    onClick={() => setCompartilhando(true)}
                    className="flex size-11 items-center justify-center rounded-full bg-black/40 text-white backdrop-blur-md active:bg-black/60"
                >
                    <Share2 className="size-5" />
                </button>
            </div>

            {/* Capa */}
            <div className="relative h-[62svh] overflow-hidden">
                <motion.div
                    style={{ y: deslocamento, scale: escala }}
                    className="absolute inset-0 origin-bottom"
                >
                    {evento.capa ? (
                        <button
                            type="button"
                            aria-label="Ver a imagem inteira"
                            onClick={() => setVerCapa(true)}
                            className="absolute inset-0 size-full"
                        >
                            <Imagem
                                imagem={evento.capa}
                                alt=""
                                sizes="(max-width: 512px) 100vw, 512px"
                                prioridade
                                className="size-full"
                            />
                        </button>
                    ) : (
                        <CapaGerada
                            semente={evento.slug}
                            titulo={evento.titulo}
                            className="size-full pb-24"
                            tamanhoTitulo="text-6xl"
                        />
                    )}
                </motion.div>
                <div className="pointer-events-none absolute inset-x-0 bottom-0 h-2/5 bg-gradient-to-t from-background to-transparent" />
                {evento.capa && !evento.capa_do_local && (
                    <span className="pointer-events-none absolute right-3 bottom-20 flex items-center gap-1 rounded-full bg-black/45 px-2.5 py-1 text-xs text-white backdrop-blur-md">
                        <Maximize2 className="size-3.5" /> Ver flyer
                    </span>
                )}
            </div>

            <article className="relative -mt-16 space-y-7 px-5">
                <header>
                    <div className="flex flex-wrap gap-2">
                        {cancelado && (
                            <span className="rounded-full bg-danger px-2.5 py-1 text-xs font-bold text-white uppercase">
                                Cancelado
                            </span>
                        )}
                        {aoVivo && (
                            <span
                                className={cn(
                                    'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold text-white uppercase',
                                    funcionamento ? 'bg-success' : 'bg-danger',
                                )}
                            >
                                <span className="size-1.5 animate-pulse rounded-full bg-white" />{' '}
                                {funcionamento
                                    ? 'Aberto agora'
                                    : 'Acontecendo agora'}
                            </span>
                        )}
                        {evento.categorias.map((categoria) => (
                            <span
                                key={categoria.slug}
                                className="rounded-full bg-surface-2 px-2.5 py-1 text-xs font-medium text-muted"
                            >
                                {categoria.nome}
                            </span>
                        ))}
                    </div>
                    <h1 className="mt-3 font-display text-4xl leading-[1.05] font-extrabold tracking-tight text-balance">
                        {evento.titulo}
                    </h1>
                </header>

                <ul className="space-y-4">
                    <Info
                        icone={CalendarDays}
                        titulo={`${diaRelativo(evento.inicia_em)}, ${funcionamento ? 'aberto das ' : ''}${hora(evento.inicia_em)}${evento.termina_em ? ` às ${hora(evento.termina_em)}` : ''}`}
                    >
                        {new Date(evento.inicia_em).toLocaleDateString(
                            'pt-BR',
                            {
                                day: 'numeric',
                                month: 'long',
                                timeZone: 'America/Sao_Paulo',
                            },
                        )}
                    </Info>
                    <Info icone={MapPin} titulo={evento.local.nome}>
                        {[endereco, evento.local.bairro, evento.local.cidade]
                            .filter(Boolean)
                            .join(' · ')}
                        <a
                            href={`https://www.google.com/maps/dir/?api=1&destination=${evento.local.latitude},${evento.local.longitude}`}
                            target="_blank"
                            rel="noreferrer"
                            className="mt-1.5 flex items-center gap-1 font-semibold text-primary"
                        >
                            <Navigation className="size-4" /> Como chegar
                        </a>
                    </Info>
                    {valor && (
                        <Info icone={Ticket} titulo={valor}>
                            {detalhe.link_ingresso && (
                                <a
                                    href={detalhe.link_ingresso}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="flex items-center gap-1 font-semibold text-primary"
                                >
                                    Comprar ingresso{' '}
                                    <ChevronRight className="size-4" />
                                </a>
                            )}
                        </Info>
                    )}
                </ul>

                <Secao titulo="Termômetro">
                    <div className="rounded-3xl bg-surface p-5">
                        <BarraTermometro nota={evento.termometro} />
                        <div className="mt-5 grid grid-cols-3 divide-x divide-border text-center">
                            <Numero valor={evento.total_vou} rotulo="vão" />
                            <Numero
                                valor={evento.total_talvez}
                                rotulo="talvez"
                            />
                            <Numero
                                valor={detalhe.total_visualizacoes}
                                rotulo="viram"
                                icone={Eye}
                            />
                        </div>
                    </div>
                </Secao>

                <QuemVai
                    slug={evento.slug}
                    total={evento.total_vou + evento.total_talvez}
                    podeConfirmar={!cancelado && !encerrado}
                />

                <PerfilDoPublico perfil={detalhe.perfil_publico} />

                {detalhe.atracoes.length > 0 && (
                    <Secao
                        titulo={
                            detalhe.atracoes.length === 1
                                ? 'Atração'
                                : 'Atrações'
                        }
                    >
                        <ul className="divide-y divide-border rounded-3xl bg-surface">
                            {detalhe.atracoes.map((atracao) => (
                                <li
                                    key={atracao.slug}
                                    className="flex items-center gap-3 p-4"
                                >
                                    <span className="flex size-10 items-center justify-center rounded-full bg-surface-2">
                                        <Mic2 className="size-5 text-muted" />
                                    </span>
                                    <span className="flex-1 font-semibold">
                                        {atracao.nome}
                                    </span>
                                    {atracao.instagram && (
                                        <a
                                            href={`https://instagram.com/${atracao.instagram}`}
                                            target="_blank"
                                            rel="noreferrer"
                                            aria-label={`Instagram de ${atracao.nome}`}
                                            className="flex size-11 items-center justify-center rounded-full text-muted active:bg-surface-2"
                                        >
                                            <Instagram className="size-5" />
                                        </a>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </Secao>
                )}

                {detalhe.descricao && (
                    <Secao titulo="Sobre">
                        <Descricao texto={detalhe.descricao} />
                    </Secao>
                )}

                {detalhe.horarios.length > 0 && (
                    <Secao titulo="Horário de funcionamento">
                        <HorarioDaSemana horarios={detalhe.horarios} />
                    </Secao>
                )}

                {funcionamento &&
                    !cancelado &&
                    Date.parse(evento.inicia_em) <= Date.now() && (
                        <AvisarFechado slug={evento.slug} />
                    )}

                <DenunciarEvento slug={evento.slug} />
            </article>

            <BarraDeAcao
                detalhe={detalhe}
                cancelado={cancelado}
                encerrado={encerrado}
                onCompartilhar={() => setCompartilhando(true)}
            />

            <CompartilharStory
                aberto={compartilhando}
                onFechar={() => setCompartilhando(false)}
                evento={evento}
                status={detalhe.minha_presenca?.status ?? null}
            />

            <AnimatePresence>
                {verCapa && evento.capa && (
                    <motion.div
                        className="fixed inset-0 z-50 flex items-center justify-center bg-black"
                        initial={{ opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={{ opacity: 0 }}
                        onClick={() => setVerCapa(false)}
                    >
                        <motion.div
                            className="relative size-full"
                            initial={{ scale: 0.92 }}
                            animate={{ scale: 1 }}
                            exit={{ scale: 0.92 }}
                            drag="y"
                            dragConstraints={{ top: 0, bottom: 0 }}
                            dragElastic={0.7}
                            onDragEnd={(_, info) =>
                                Math.abs(info.offset.y) > 120 &&
                                setVerCapa(false)
                            }
                        >
                            <Imagem
                                imagem={evento.capa}
                                alt={`Flyer de ${evento.titulo}`}
                                sizes="100vw"
                                ajuste="contain"
                                className="size-full !bg-black"
                            />
                        </motion.div>
                        <button
                            type="button"
                            aria-label="Fechar"
                            className="absolute top-2 right-2 flex size-11 items-center justify-center rounded-full pt-safe text-white"
                        >
                            <X className="size-6" />
                        </button>
                    </motion.div>
                )}
            </AnimatePresence>
        </div>
    );
}

function Info({
    icone: Icone,
    titulo,
    children,
}: {
    icone: typeof MapPin;
    titulo: string;
    children?: ReactNode;
}) {
    return (
        <li className="flex gap-4">
            <span className="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-surface">
                <Icone className="size-5 text-primary" />
            </span>
            <div className="min-w-0 pt-0.5">
                <p className="font-semibold">{titulo}</p>
                {children && (
                    <div className="text-sm text-muted">{children}</div>
                )}
            </div>
        </li>
    );
}

function Secao({
    titulo,
    children,
    acao,
}: {
    titulo: string;
    children: ReactNode;
    acao?: ReactNode;
}) {
    return (
        <section>
            <div className="mb-3 flex items-center justify-between">
                <h2 className="font-display text-xl font-bold">{titulo}</h2>
                {acao}
            </div>
            {children}
        </section>
    );
}

function Numero({
    valor,
    rotulo,
    icone: Icone,
}: {
    valor: number;
    rotulo: string;
    icone?: typeof Eye;
}) {
    return (
        <div>
            <p className="font-display text-2xl font-bold tabular-nums">
                {valor.toLocaleString('pt-BR')}
            </p>
            <p className="flex items-center justify-center gap-1 text-xs text-muted">
                {Icone && <Icone className="size-3.5" />}
                {rotulo}
            </p>
        </div>
    );
}

function Descricao({ texto }: { texto: string }) {
    const [aberta, setAberta] = useState(false);
    const longa = texto.length > 280;

    return (
        <div>
            <p
                className={cn(
                    'text-[15px] leading-relaxed whitespace-pre-line text-foreground/85',
                    longa && !aberta && 'line-clamp-5',
                )}
            >
                {texto}
            </p>
            {longa && (
                <button
                    type="button"
                    onClick={() => setAberta(!aberta)}
                    className="mt-2 min-h-11 font-semibold text-primary"
                >
                    {aberta ? 'Ler menos' : 'Ler mais'}
                </button>
            )}
        </div>
    );
}

function QuemVai({
    slug,
    total,
    podeConfirmar,
}: {
    slug: string;
    total: number;
    /** Sem ninguém confirmado, convida a ser o primeiro (só se ainda dá para confirmar). */
    podeConfirmar: boolean;
}) {
    const token = useToken();
    const location = window.location.pathname;
    const pessoas = useQuemVai(slug, token !== null && total > 0);
    const [aberto, setAberto] = useState(false);
    const [selecionada, setSelecionada] =
        useState<App.Data.PessoaPresenteData | null>(null);
    const lista = pessoas.data?.data ?? [];

    if (total === 0) {
        return podeConfirmar ? (
            <Secao titulo="Quem vai">
                <p className="rounded-3xl bg-surface p-4 text-sm text-muted">
                    Ninguém confirmou ainda. Seja o primeiro e chame a galera!
                </p>
            </Secao>
        ) : null;
    }

    return (
        <Secao
            titulo="Quem vai"
            acao={
                lista.length > 0 && (
                    <button
                        type="button"
                        onClick={() => setAberto(true)}
                        className="min-h-11 text-sm font-semibold text-primary"
                    >
                        Ver todos
                    </button>
                )
            }
        >
            {token === null ? (
                <Link
                    to={rotas.entrar(location)}
                    className="flex items-center gap-3 rounded-3xl bg-surface p-4 active:bg-surface-2"
                >
                    <span className="flex -space-x-2">
                        {[0, 1, 2].map((i) => (
                            <span
                                key={i}
                                className="size-9 rounded-full border-2 border-surface bg-surface-2"
                            />
                        ))}
                    </span>
                    <span className="flex-1 text-sm">
                        <span className="font-semibold">
                            Entre para ver quem você conhece
                        </span>
                        <span className="block text-muted">
                            Cada pessoa escolhe quem pode ver.
                        </span>
                    </span>
                    <ChevronRight className="size-5 text-muted" />
                </Link>
            ) : pessoas.isPending ? (
                <div className="h-16 animate-pulse rounded-3xl bg-surface" />
            ) : lista.length === 0 ? (
                <p className="rounded-3xl bg-surface p-4 text-sm text-muted">
                    Ninguém que você pode ver confirmou ainda. As outras pessoas
                    foram de forma anônima.
                </p>
            ) : (
                <button
                    type="button"
                    onClick={() => setAberto(true)}
                    className="flex w-full items-center gap-3 rounded-3xl bg-surface p-4 text-left active:bg-surface-2"
                >
                    <span className="flex -space-x-2.5">
                        {lista.slice(0, 5).map((pessoa) => (
                            <Avatar
                                key={pessoa.public_id}
                                nome={pessoa.nome}
                                url={pessoa.avatar_url}
                                semente={pessoa.public_id}
                                className="size-10 border-2 border-surface"
                            />
                        ))}
                    </span>
                    <span className="flex-1 text-sm">
                        <span className="font-semibold">
                            {lista[0]?.nome.split(' ')[0]}
                        </span>
                        {lista.length > 1 && (
                            <span className="text-muted">
                                {' '}
                                e mais{' '}
                                {(pessoas.data?.meta.total ?? lista.length) - 1}
                            </span>
                        )}
                    </span>
                    <ChevronRight className="size-5 text-muted" />
                </button>
            )}

            <Painel
                aberto={aberto}
                onFechar={() => setAberto(false)}
                titulo="Quem vai"
            >
                <ul className="divide-y divide-border">
                    {lista.map((pessoa) => (
                        <li
                            key={pessoa.public_id}
                            className="flex items-center gap-1"
                        >
                            <button
                                type="button"
                                onClick={() => {
                                    setAberto(false);
                                    setSelecionada(pessoa);
                                }}
                                className="-ml-2 flex min-w-0 flex-1 items-center gap-3 rounded-2xl px-2 py-3 text-left active:bg-surface-2"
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
                                    <span className="block text-sm text-muted">
                                        {pessoa.status === 'vou'
                                            ? 'Vai'
                                            : 'Talvez'}
                                        {pessoa.voce_segue && ' · você segue'}
                                    </span>
                                </span>
                            </button>
                            {pessoa.instagram && (
                                <a
                                    href={`https://instagram.com/${pessoa.instagram}`}
                                    target="_blank"
                                    rel="noreferrer"
                                    aria-label={`Instagram de ${pessoa.nome}`}
                                    className="flex size-11 items-center justify-center rounded-full text-muted active:bg-surface-2"
                                >
                                    <Instagram className="size-5" />
                                </a>
                            )}
                        </li>
                    ))}
                </ul>
            </Painel>

            <PainelPessoa
                pessoa={selecionada}
                onFechar={() => setSelecionada(null)}
            />
        </Secao>
    );
}

/**
 * "Estava fechado?": quem chegou e encontrou o local fechado avisa a moderação, que confere e marca
 * o dia como fechado no cadastro do local (quem confirmou presença vê o aviso de cancelado).
 */
function AvisarFechado({ slug }: { slug: string }) {
    const token = useToken();
    const navigate = useNavigate();
    const avisar = useDenunciar();
    const [aberto, setAberto] = useState(false);
    const [descricao, setDescricao] = useState('');

    const fechar = () => {
        setAberto(false);
        setDescricao('');
    };

    const enviar = () =>
        avisar.mutate(
            {
                tipo: 'evento',
                alvo: slug,
                motivo: 'local_fechado',
                descricao: descricao.trim() || null,
            },
            {
                onSuccess: () => {
                    vibrar(15);
                    toast.success('Valeu pelo aviso!', {
                        description:
                            'Vamos conferir e acertar o horário do local.',
                    });
                    fechar();
                },
                onError: () =>
                    toast.error('Não deu para enviar. Tente de novo.'),
            },
        );

    return (
        <div className="mt-8 flex justify-center">
            <button
                type="button"
                onClick={() =>
                    token === null
                        ? void navigate(rotas.entrar(rotas.evento(slug)))
                        : setAberto(true)
                }
                className="flex min-h-11 items-center gap-2 rounded-full bg-surface px-4 text-sm font-medium active:bg-surface-2"
            >
                <CircleSlash className="size-4 text-warm" /> Chegou e estava
                fechado? Avise
            </button>
            <Painel aberto={aberto} onFechar={fechar} titulo="Estava fechado?">
                <div className="space-y-5">
                    <p className="text-sm text-muted">
                        Seu aviso ajuda quem ainda vai sair de casa. A gente
                        confere e acerta o horário do local.
                    </p>
                    <div className="space-y-1.5">
                        <label
                            htmlFor="aviso-fechado"
                            className="text-sm font-semibold"
                        >
                            Conte mais (opcional)
                        </label>
                        <textarea
                            id="aviso-fechado"
                            rows={3}
                            maxLength={1000}
                            value={descricao}
                            onChange={(event) =>
                                setDescricao(event.target.value)
                            }
                            className="block w-full rounded-2xl border border-border bg-background px-4 py-3 text-base placeholder:text-muted/70 focus:border-primary focus:outline-none"
                            placeholder="Ex.: cheguei às 20h e estava com as portas fechadas"
                        />
                    </div>
                    <Botao
                        tamanho="lg"
                        className="w-full"
                        carregando={avisar.isPending}
                        onClick={enviar}
                    >
                        Avisar que estava fechado
                    </Botao>
                </div>
            </Painel>
        </div>
    );
}

function DenunciarEvento({ slug }: { slug: string }) {
    const token = useToken();
    const navigate = useNavigate();
    const [aberto, setAberto] = useState(false);

    return (
        <div className="mt-10 flex justify-center">
            <button
                type="button"
                onClick={() =>
                    token === null
                        ? void navigate(rotas.entrar(rotas.evento(slug)))
                        : setAberto(true)
                }
                className="flex min-h-11 items-center gap-2 px-3 text-sm text-muted active:text-foreground"
            >
                <Flag className="size-4" /> Denunciar este evento
            </button>
            <PainelDenuncia
                tipo="evento"
                alvo={slug}
                nome="evento"
                aberto={aberto}
                onFechar={() => setAberto(false)}
            />
        </div>
    );
}

function PerfilDoPublico({ perfil }: { perfil: App.Data.PerfilPublicoData }) {
    if (!perfil.disponivel) {
        if (perfil.total === 0) {
            return null;
        }

        return (
            <Secao titulo="Público">
                <p className="rounded-3xl bg-surface p-4 text-sm text-muted">
                    O perfil do público aparece a partir de {perfil.minimo}{' '}
                    confirmações. Faltam {perfil.minimo - perfil.total}.
                </p>
            </Secao>
        );
    }

    return (
        <Secao titulo="Público">
            <div className="space-y-5 rounded-3xl bg-surface p-5">
                <Barras titulo="Gênero" grupos={perfil.generos} />
                <Barras titulo="Idade" grupos={perfil.faixas} />
                <p className="text-xs text-muted">
                    Aproximado, a partir de quem confirmou. Ninguém é
                    identificado.
                </p>
            </div>
        </Secao>
    );
}

function Barras({
    titulo,
    grupos,
}: {
    titulo: string;
    grupos: App.Data.GrupoPerfilData[];
}) {
    if (grupos.length === 0) {
        return null;
    }

    return (
        <div>
            <p className="mb-2 text-sm font-semibold text-muted">{titulo}</p>
            <ul className="space-y-2">
                {grupos.map((grupo) => (
                    <li
                        key={grupo.chave}
                        className="grid grid-cols-[5.5rem_1fr_2.5rem] items-center gap-3 text-sm"
                    >
                        <span className="truncate">{grupo.label}</span>
                        <span className="h-2 overflow-hidden rounded-full bg-surface-2">
                            <motion.span
                                className="block h-full rounded-full bg-primary"
                                initial={{ width: 0 }}
                                whileInView={{ width: `${grupo.percentual}%` }}
                                viewport={{ once: true }}
                                transition={{
                                    duration: 0.8,
                                    ease: [0.22, 1, 0.36, 1],
                                }}
                            />
                        </span>
                        <span className="text-right text-muted tabular-nums">
                            {grupo.percentual}%
                        </span>
                    </li>
                ))}
            </ul>
        </div>
    );
}

/**
 * Barra fixa embaixo: arrastar para confirmar ou, já confirmado, a presença e quem pode vê-la.
 * Sem login (ou com perfil incompleto), o gesto leva para entrar e volta confirmando sozinho.
 */
function BarraDeAcao({
    detalhe,
    cancelado,
    encerrado,
    onCompartilhar,
}: {
    detalhe: App.Data.EventoDetalheData;
    cancelado: boolean;
    encerrado: boolean;
    onCompartilhar: () => void;
}) {
    const { evento, minha_presenca: presenca } = detalhe;
    const navigate = useNavigate();
    const [params, setParams] = useSearchParams();
    const token = useToken();
    const perfil = usePerfil();
    const mutacao = usePresenca(evento.slug);
    const [painelVisibilidade, setPainelVisibilidade] = useState(false);
    const [comemorar, setComemorar] = useState(false);
    const autoConfirmou = useRef(false);

    const confirmar = (
        status: App.Enums.StatusPresenca,
        visibilidade?: App.Enums.Visibilidade,
    ) => {
        const aqui = `${rotas.evento(evento.slug)}?confirmar=${status}`;

        if (token === null) {
            void navigate(rotas.entrar(aqui));

            return;
        }

        if (perfil.data && !perfil.data.perfil_completo) {
            void navigate(rotas.completarPerfil(aqui));

            return;
        }

        const primeira = presenca === null;

        mutacao.mutate(
            { status, ...(visibilidade ? { visibilidade } : {}) },
            {
                onSuccess: () => {
                    if (primeira && status === 'vou') {
                        vibrar(30);
                        setComemorar(true);
                        window.setTimeout(() => setComemorar(false), 1800);
                        toast.success('Presença confirmada!', {
                            description: 'Chame a galera pelo Story.',
                            action: {
                                label: 'Postar',
                                onClick: onCompartilhar,
                            },
                        });
                    }
                },
                onError: (erro) => {
                    if (erro instanceof ApiError && erro.campo('perfil')) {
                        void navigate(rotas.completarPerfil(aqui));
                    } else if (
                        erro instanceof ApiError &&
                        erro.campo('termos')
                    ) {
                        void navigate(rotas.aceitarTermos(aqui));
                    } else {
                        toast.error(
                            erro instanceof ApiError
                                ? (erro.campo('evento') ?? erro.message)
                                : 'Não deu para confirmar.',
                        );
                    }
                },
            },
        );
    };

    // Voltando do login com ?confirmar=vou: confirma sozinho uma vez.
    const pedido = params.get('confirmar');
    const confirmarAtual = useRef(confirmar);
    confirmarAtual.current = confirmar;
    const perfilCompleto = perfil.data?.perfil_completo;
    const jaConfirmou = presenca !== null;

    useEffect(() => {
        if (
            !pedido ||
            autoConfirmou.current ||
            token === null ||
            perfilCompleto === undefined
        ) {
            return;
        }

        autoConfirmou.current = true;
        setParams(
            (atual) => {
                atual.delete('confirmar');

                return atual;
            },
            { replace: true },
        );

        if (
            perfilCompleto &&
            !jaConfirmou &&
            (pedido === 'vou' || pedido === 'talvez')
        ) {
            confirmarAtual.current(pedido);
        }
    }, [pedido, token, perfilCompleto, jaConfirmou, setParams]);

    const desfazer = () => {
        mutacao.mutate(null, {
            onSuccess: () => {
                toast('Presença desfeita', {
                    action: {
                        label: 'Desfazer',
                        onClick: () =>
                            confirmar(
                                presenca?.status ?? 'vou',
                                presenca?.visibilidade,
                            ),
                    },
                });
            },
        });
    };

    const visibilidade = presenca
        ? opcaoVisibilidade(presenca.visibilidade)
        : null;

    return (
        <div className="fixed inset-x-0 bottom-0 z-30 mx-auto max-w-lg border-t border-border/60 bg-background/90 pb-safe backdrop-blur-xl">
            <div className="p-4">
                {cancelado ? (
                    <p className="flex min-h-14 items-center justify-center gap-2 rounded-2xl bg-danger/15 font-semibold text-danger">
                        <TriangleAlert className="size-5" /> Este evento foi
                        cancelado
                    </p>
                ) : encerrado ? (
                    <p className="flex min-h-14 items-center justify-center rounded-2xl bg-surface font-semibold text-muted">
                        Este evento já aconteceu
                    </p>
                ) : presenca === null ? (
                    <div className="flex items-center gap-3">
                        <ArrastarParaConfirmar
                            rotulo="Arraste para confirmar"
                            onConfirmar={() => confirmar('vou')}
                            carregando={mutacao.isPending}
                            className="flex-1"
                        />
                        <button
                            type="button"
                            onClick={() => confirmar('talvez')}
                            disabled={mutacao.isPending}
                            className="min-h-16 shrink-0 rounded-full px-4 text-sm font-semibold text-muted active:bg-surface"
                        >
                            Talvez
                        </button>
                    </div>
                ) : (
                    <motion.div
                        initial={{ y: 12, opacity: 0 }}
                        animate={{ y: 0, opacity: 1 }}
                        className="flex items-center gap-3"
                    >
                        <motion.span
                            animate={
                                comemorar
                                    ? {
                                          scale: [1, 1.35, 1],
                                          rotate: [0, -12, 8, 0],
                                      }
                                    : {}
                            }
                            transition={{ duration: 0.6 }}
                            className={cn(
                                'flex size-14 shrink-0 items-center justify-center rounded-full',
                                presenca.status === 'vou'
                                    ? 'bg-primary text-primary-foreground'
                                    : 'bg-surface-2 text-warm',
                            )}
                        >
                            {mutacao.isPending ? (
                                <Girando />
                            ) : (
                                <PartyPopper className="size-6" />
                            )}
                        </motion.span>
                        <div className="min-w-0 flex-1">
                            <p className="font-display text-lg leading-tight font-bold">
                                {presenca.status === 'vou'
                                    ? 'Você vai!'
                                    : 'Você talvez vá'}
                            </p>
                            <button
                                type="button"
                                onClick={() => setPainelVisibilidade(true)}
                                className="flex min-h-8 items-center gap-1 text-sm text-muted"
                            >
                                {visibilidade && (
                                    <visibilidade.icone className="size-4" />
                                )}
                                Visível para: {visibilidade?.rotulo}
                                <ChevronRight className="size-4" />
                            </button>
                        </div>
                        <Botao
                            variante="secundario"
                            tamanho="icone"
                            aria-label="Postar no Story"
                            onClick={onCompartilhar}
                        >
                            <Instagram className="size-5" />
                        </Botao>
                        <Botao
                            variante="secundario"
                            onClick={() =>
                                confirmar(
                                    presenca.status === 'vou'
                                        ? 'talvez'
                                        : 'vou',
                                )
                            }
                            disabled={mutacao.isPending}
                        >
                            {presenca.status === 'vou' ? 'Talvez' : 'Vou'}
                        </Botao>
                    </motion.div>
                )}
            </div>

            <AnimatePresence>{comemorar && <Confete />}</AnimatePresence>

            {presenca && (
                <Painel
                    aberto={painelVisibilidade}
                    onFechar={() => setPainelVisibilidade(false)}
                    titulo="Quem pode ver que você vai?"
                >
                    <EscolhaVisibilidade
                        valor={presenca.visibilidade}
                        onEscolher={(nova) => {
                            confirmar(presenca.status, nova);
                            setPainelVisibilidade(false);
                        }}
                    />
                    <button
                        type="button"
                        onClick={() => {
                            setPainelVisibilidade(false);
                            desfazer();
                        }}
                        className="mt-5 min-h-12 w-full rounded-2xl font-semibold text-danger active:bg-danger/10"
                    >
                        Não vou mais
                    </button>
                </Painel>
            )}
        </div>
    );
}

/** Explosão curta de confete ao confirmar presença. */
function Confete() {
    const cores = [
        'var(--color-primary)',
        'var(--color-warm)',
        'var(--color-cool)',
        'var(--color-success)',
        '#ffffff',
    ];

    return (
        <div
            aria-hidden
            className="pointer-events-none fixed inset-x-0 bottom-24 z-40 mx-auto flex h-0 max-w-lg justify-center"
        >
            {Array.from({ length: 28 }, (_, i) => {
                const angulo = Math.PI * (i / 27) + Math.PI;
                const forca = 140 + ((i * 37) % 90);

                return (
                    <motion.span
                        key={i}
                        className="absolute size-2 rounded-[2px]"
                        style={{ backgroundColor: cores[i % cores.length] }}
                        initial={{ x: 0, y: 0, opacity: 1, rotate: 0 }}
                        animate={{
                            x: Math.cos(angulo) * forca,
                            y: [
                                0,
                                Math.sin(angulo) * forca,
                                Math.sin(angulo) * forca + 160,
                            ],
                            opacity: [1, 1, 0],
                            rotate: 360 + i * 25,
                        }}
                        exit={{ opacity: 0 }}
                        transition={{ duration: 1.4, ease: 'easeOut' }}
                    />
                );
            })}
        </div>
    );
}

function HorarioDaSemana({
    horarios,
}: {
    horarios: App.Data.LocalHorarioData[];
}) {
    return (
        <div className="rounded-3xl bg-surface p-4">
            <ul className="space-y-1.5 text-sm">
                {semana(horarios, diaDaNoite()).map((dia) => (
                    <li
                        key={dia.nome}
                        className={cn(
                            'flex justify-between gap-4',
                            dia.hoje ? 'font-semibold' : 'text-muted',
                        )}
                    >
                        <span>{dia.nome}</span>
                        <span className="text-right">{dia.texto}</span>
                    </li>
                ))}
            </ul>
            <p className="mt-3 text-xs text-muted">
                Horário informado pelo local. Pode mudar em feriados.
            </p>
        </div>
    );
}
