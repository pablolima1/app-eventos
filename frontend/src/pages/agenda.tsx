import {
    CalendarX2,
    Check,
    ChevronDown,
    LocateFixed,
    MapPin,
    Megaphone,
    Navigation,
    RefreshCw,
    WifiOff,
} from 'lucide-react';
import { motion } from 'motion/react';
import { Fragment, useEffect, useMemo, useState } from 'react';
import type { ReactNode } from 'react';
import { Link } from 'react-router';
import { toast } from 'sonner';
import { Botao, Girando } from '@/components/botao';
import { EstadoVazio } from '@/components/estado-vazio';
import {
    EventoCard,
    EventoCardDestaque,
    EventoCardEsqueleto,
    EventoCardLocal,
} from '@/components/evento-card';
import { CardSocial } from '@/components/card-social';
import { LocaisAbertos } from '@/components/locais-abertos';
import { Painel } from '@/components/painel';
import { useAoAparecer } from '@/hooks/use-ao-aparecer';
import { ApiError } from '@/lib/api';
import {
    useAgenda,
    useCategorias,
    useCidades,
    useLocaisAbertos,
    usePerfil,
} from '@/lib/consultas';
import { diaDaAgenda } from '@/lib/formatters';
import { useCidadeEscolhida } from '@/lib/preferencias';
import { rotas } from '@/lib/rotas';
import type { FiltrosAgenda } from '@/lib/tipos';
import { cn, vibrar } from '@/lib/utils';

const PERIODOS: { valor: App.Enums.PeriodoAgenda; rotulo: string }[] = [
    { valor: 'hoje', rotulo: 'Hoje' },
    { valor: 'fim_de_semana', rotulo: 'Fim de semana' },
    { valor: 'proximos', rotulo: 'Próximos' },
];

const PERTO = 'perto';
const CIDADE_PADRAO = 'pedro-leopoldo';

type Posicao = { latitude: number; longitude: number };

function pedirPosicao(): Promise<Posicao> {
    return new Promise((resolver, rejeitar) => {
        if (!('geolocation' in navigator)) {
            rejeitar(new Error('sem geolocalização'));

            return;
        }

        navigator.geolocation.getCurrentPosition(
            ({ coords }) =>
                resolver({
                    latitude: coords.latitude,
                    longitude: coords.longitude,
                }),
            rejeitar,
            {
                enableHighAccuracy: false,
                timeout: 10_000,
                maximumAge: 5 * 60_000,
            },
        );
    });
}

export default function AgendaPage() {
    const [periodo, setPeriodo] = useState<App.Enums.PeriodoAgenda>('hoje');
    const [categoria, setCategoria] = useState<string | null>(null);
    const [gratuito, setGratuito] = useState(false);
    const [comAtracao, setComAtracao] = useState(false);
    const [escolhaCidade, setEscolhaCidade] = useCidadeEscolhida();
    const [posicao, setPosicao] = useState<Posicao | null>(null);
    const [localizando, setLocalizando] = useState(false);
    const [painelCidade, setPainelCidade] = useState(false);

    const cidades = useCidades();
    const categorias = useCategorias();
    const perfil = usePerfil();

    const slugCidade =
        escolhaCidade && escolhaCidade !== PERTO
            ? escolhaCidade
            : (perfil.data?.cidade ??
              cidades.data?.find((c) => c.slug === CIDADE_PADRAO)?.slug ??
              cidades.data?.[0]?.slug ??
              null);
    const pertoDeMim = escolhaCidade === PERTO && posicao !== null;
    const cidadeAtual = pertoDeMim
        ? undefined
        : cidades.data?.find((c) => c.slug === slugCidade);
    const nomeRegiao = pertoDeMim ? 'Perto de você' : (cidadeAtual?.nome ?? '');

    const filtros: FiltrosAgenda = {
        periodo,
        cidade: pertoDeMim ? null : slugCidade,
        latitude: pertoDeMim ? posicao.latitude : null,
        longitude: pertoDeMim ? posicao.longitude : null,
        categoria,
        gratuito,
        com_atracao: comAtracao,
    };

    const temRegiao = pertoDeMim || slugCidade !== null;
    const agenda = useAgenda(filtros, temRegiao);
    // "Abertos agora" só em "Hoje" e sem filtro de evento. Nos outros períodos, os horários de
    // funcionamento dos locais vêm na própria lista, dia a dia.
    const filtrandoEventos = Boolean(categoria) || gratuito || comAtracao;
    const mostrarAbertos = periodo === 'hoje' && !filtrandoEventos;
    // Lista com locais abertos junto: aí o selo "Com atração" separa os eventos especiais.
    const misturaLocais = periodo !== 'hoje' && !filtrandoEventos;
    const abertos = useLocaisAbertos(
        {
            cidade: filtros.cidade,
            latitude: filtros.latitude,
            longitude: filtros.longitude,
        },
        mostrarAbertos && temRegiao,
    );
    const locaisAbertos = mostrarAbertos ? (abertos.data ?? []) : [];
    const temAbertos = locaisAbertos.length > 0;
    const eventos = useMemo(
        () => agenda.data?.pages.flatMap((pagina) => pagina.data) ?? [],
        [agenda.data],
    );
    // Com uma cidade escolhida, a API manda os eventos dela antes dos das vizinhas no raio.
    const daCidade = pertoDeMim
        ? eventos
        : eventos.filter((evento) => evento.local.cidade_slug === slugCidade);
    const vizinhos = pertoDeMim
        ? []
        : eventos.filter((evento) => evento.local.cidade_slug !== slugCidade);

    const sentinela = useAoAparecer<HTMLDivElement>(() => {
        if (agenda.hasNextPage && !agenda.isFetchingNextPage) {
            void agenda.fetchNextPage();
        }
    }, Boolean(agenda.hasNextPage));

    const usarLocalizacao = async () => {
        setLocalizando(true);

        try {
            setPosicao(await pedirPosicao());
            setEscolhaCidade(PERTO);
            setPainelCidade(false);
        } catch {
            toast.error('Não conseguimos sua localização. Escolha uma cidade.');
        } finally {
            setLocalizando(false);
        }
    };

    // Ao reabrir o app em "perto de mim", pede a posição de novo (ela não fica salva).
    const precisaLocalizar = escolhaCidade === PERTO && posicao === null;
    useEffect(() => {
        if (!precisaLocalizar) {
            return;
        }

        let ativo = true;
        void pedirPosicao()
            .then((nova) => ativo && setPosicao(nova))
            .catch(() => ativo && setEscolhaCidade(CIDADE_PADRAO));

        return () => {
            ativo = false;
        };
    }, [precisaLocalizar, setEscolhaCidade]);

    const trocarPeriodo = (valor: App.Enums.PeriodoAgenda) => {
        vibrar(6);
        setPeriodo(valor);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    return (
        <>
            <header className="sticky top-0 z-20 bg-background/85 pt-safe backdrop-blur-xl">
                <div className="flex items-center justify-between px-4 pt-3">
                    <button
                        type="button"
                        onClick={() => setPainelCidade(true)}
                        className="-ml-2 flex min-h-11 items-center gap-1.5 rounded-xl px-2 text-sm font-semibold active:bg-surface"
                    >
                        {pertoDeMim ? (
                            <LocateFixed className="size-4 text-primary" />
                        ) : (
                            <MapPin className="size-4 text-primary" />
                        )}
                        {nomeRegiao || 'Escolha a cidade'}
                        <ChevronDown className="size-4 text-muted" />
                    </button>
                    {!perfil.data && (
                        <Link
                            to={rotas.entrar()}
                            className="flex min-h-11 items-center px-2 text-sm font-semibold text-primary"
                        >
                            Entrar
                        </Link>
                    )}
                </div>

                <h1 className="px-4 pt-1 font-display text-[2rem] leading-tight font-extrabold tracking-tight">
                    O que vai rolar
                </h1>

                <div
                    role="tablist"
                    aria-label="Período"
                    className="mt-3 flex gap-1 px-4"
                >
                    {PERIODOS.map(({ valor, rotulo }) => (
                        <button
                            key={valor}
                            type="button"
                            role="tab"
                            aria-selected={periodo === valor}
                            onClick={() => trocarPeriodo(valor)}
                            className={cn(
                                'relative min-h-10 rounded-full px-4 text-sm font-semibold transition-colors',
                                periodo === valor
                                    ? 'text-background'
                                    : 'text-muted active:text-foreground',
                            )}
                        >
                            {periodo === valor && (
                                <motion.span
                                    layoutId="periodo-ativo"
                                    className="absolute inset-0 rounded-full bg-foreground"
                                    transition={{
                                        type: 'spring',
                                        stiffness: 500,
                                        damping: 38,
                                    }}
                                />
                            )}
                            <span className="relative">{rotulo}</span>
                        </button>
                    ))}
                </div>

                <div className="sem-barra flex gap-2 overflow-x-auto px-4 py-3">
                    <Chip
                        ativo={comAtracao}
                        onClick={() => setComAtracao(!comAtracao)}
                    >
                        Com atração
                    </Chip>
                    <Chip
                        ativo={gratuito}
                        onClick={() => setGratuito(!gratuito)}
                    >
                        Grátis
                    </Chip>
                    {categorias.data?.map((c) => (
                        <Chip
                            key={c.slug}
                            ativo={categoria === c.slug}
                            onClick={() =>
                                setCategoria(
                                    categoria === c.slug ? null : c.slug,
                                )
                            }
                        >
                            {c.nome}
                        </Chip>
                    ))}
                </div>
            </header>

            <main
                className={cn(
                    'px-2 transition-opacity',
                    agenda.isPlaceholderData && 'opacity-60',
                )}
            >
                <LocaisAbertos locais={locaisAbertos} />

                {temAbertos && !agenda.isError && (
                    <h2 className="px-2 pb-1 font-display text-lg font-bold">
                        Eventos de hoje
                    </h2>
                )}

                {agenda.isPending ? (
                    <div className="space-y-2 px-2">
                        <EventoCardEsqueleto destaque />
                        {Array.from({ length: 4 }, (_, i) => (
                            <EventoCardEsqueleto key={i} />
                        ))}
                    </div>
                ) : agenda.isError ? (
                    <EstadoVazio
                        icone={
                            agenda.error instanceof ApiError &&
                            agenda.error.status === 0
                                ? WifiOff
                                : RefreshCw
                        }
                        titulo="Não deu para carregar a agenda"
                        texto={agenda.error.message}
                    >
                        <Botao
                            variante="secundario"
                            onClick={() => void agenda.refetch()}
                        >
                            Tentar de novo
                        </Botao>
                    </EstadoVazio>
                ) : eventos.length === 0 && temAbertos ? (
                    <>
                        <p className="mx-2 mb-4 rounded-2xl bg-surface px-4 py-3 text-sm text-muted">
                            Nenhum evento especial hoje. Os bares e restaurantes
                            acima estão abertos.
                        </p>
                        <ConviteDivulgar />
                    </>
                ) : eventos.length === 0 ? (
                    <EstadoVazio
                        icone={CalendarX2}
                        titulo={
                            periodo === 'hoje'
                                ? 'Nada marcado para hoje'
                                : 'Nenhum evento encontrado'
                        }
                        texto={
                            filtrandoEventos
                                ? 'Tente tirar algum filtro.'
                                : 'Os eventos aparecem aqui assim que forem publicados.'
                        }
                    >
                        {periodo !== 'proximos' && (
                            <Botao
                                variante="secundario"
                                onClick={() => trocarPeriodo('proximos')}
                            >
                                Ver os próximos eventos
                            </Botao>
                        )}
                        <ConviteDivulgar />
                    </EstadoVazio>
                ) : (
                    <>
                        {daCidade.length > 0 ? (
                            <GrupoDeEventos
                                eventos={daCidade}
                                periodo={periodo}
                                misturaLocais={misturaLocais}
                                prioridade
                                cardSocial={<CardSocial />}
                            />
                        ) : (
                            <p className="mx-2 rounded-2xl bg-surface px-4 py-3 text-sm text-muted">
                                {periodo === 'hoje'
                                    ? `Nada marcado em ${nomeRegiao} hoje.`
                                    : `Nenhum evento em ${nomeRegiao} neste período.`}{' '}
                                Veja o que tem por perto.
                            </p>
                        )}

                        {vizinhos.length > 0 && (
                            <>
                                <DivisoriaVizinhas
                                    cidade={nomeRegiao}
                                    raioKm={cidadeAtual?.raio_km}
                                />
                                <GrupoDeEventos
                                    eventos={vizinhos}
                                    periodo={periodo}
                                    misturaLocais={misturaLocais}
                                    prioridade={daCidade.length === 0}
                                    cardSocial={
                                        daCidade.length === 0 ? (
                                            <CardSocial />
                                        ) : null
                                    }
                                />
                            </>
                        )}

                        <div
                            ref={sentinela}
                            className="flex justify-center py-8"
                        >
                            {agenda.isFetchingNextPage && (
                                <Girando className="text-muted" />
                            )}
                        </div>
                        {!agenda.hasNextPage && <ConviteDivulgar />}
                    </>
                )}
            </main>

            <Painel
                aberto={painelCidade}
                onFechar={() => setPainelCidade(false)}
                titulo="Onde você está?"
            >
                <ul className="space-y-1">
                    <li>
                        <button
                            type="button"
                            onClick={() => void usarLocalizacao()}
                            className="flex min-h-14 w-full items-center gap-3 rounded-2xl px-3 text-left font-semibold active:bg-surface-2"
                        >
                            {localizando ? (
                                <Girando className="size-5 text-primary" />
                            ) : (
                                <LocateFixed className="size-5 text-primary" />
                            )}
                            Perto de mim
                            {pertoDeMim && (
                                <Check className="ml-auto size-5 text-primary" />
                            )}
                        </button>
                    </li>
                    {cidades.data?.map((cidade) => (
                        <li key={cidade.slug}>
                            <button
                                type="button"
                                onClick={() => {
                                    setEscolhaCidade(cidade.slug);
                                    setPainelCidade(false);
                                }}
                                className="flex min-h-14 w-full items-center gap-3 rounded-2xl px-3 text-left active:bg-surface-2"
                            >
                                <MapPin className="size-5 text-muted" />
                                <span>
                                    {cidade.nome}
                                    <span className="block text-xs text-muted">
                                        e região, até {cidade.raio_km} km
                                    </span>
                                </span>
                                {!pertoDeMim && slugCidade === cidade.slug && (
                                    <Check className="ml-auto size-5 text-primary" />
                                )}
                            </button>
                        </li>
                    ))}
                </ul>
            </Painel>
        </>
    );
}

/**
 * Destaques no topo e os demais agrupados por dia (exceto em "hoje"). Fora de "hoje", a lista
 * mistura os eventos com atração (card com flyer e selo) e os locais abertos (linha compacta),
 * na ordem da API: em cada dia, os com atração primeiro.
 */
function GrupoDeEventos({
    eventos,
    periodo,
    misturaLocais,
    prioridade,
    cardSocial = null,
}: {
    eventos: App.Data.EventoResumoData[];
    periodo: App.Enums.PeriodoAgenda;
    misturaLocais: boolean;
    prioridade: boolean;
    /** Card social no meio da lista: depois do 3º item (ou no fim, se a lista for menor). */
    cardSocial?: ReactNode;
}) {
    const destaques = eventos.filter((evento) => evento.em_destaque);
    const demais = eventos.filter((evento) => !evento.em_destaque);
    let ultimoDia = '';

    return (
        <>
            {destaques.length > 0 && (
                <section
                    aria-label="Em destaque"
                    className="space-y-3 px-2 pb-4"
                >
                    {destaques.map((evento, i) => (
                        <EventoCardDestaque
                            key={evento.slug}
                            evento={evento}
                            comAtracao={misturaLocais}
                            prioridade={prioridade && i === 0}
                        />
                    ))}
                </section>
            )}

            <ul>
                {demais.map((evento, i) => {
                    const dia = diaDaAgenda(evento.inicia_em);
                    const novoDia = periodo !== 'hoje' && dia !== ultimoDia;
                    ultimoDia = dia;
                    const comPrioridade =
                        prioridade && destaques.length === 0 && i < 3;

                    return (
                        <Fragment key={evento.slug}>
                            {novoDia && (
                                <li className="px-2 pt-5 pb-1 font-display text-lg font-bold first:pt-1">
                                    {dia}
                                </li>
                            )}
                            <li>
                                {evento.tipo === 'funcionamento' ? (
                                    <EventoCardLocal
                                        evento={evento}
                                        prioridade={comPrioridade}
                                    />
                                ) : (
                                    <EventoCard
                                        evento={evento}
                                        comAtracao={misturaLocais}
                                        prioridade={comPrioridade}
                                    />
                                )}
                            </li>
                            {cardSocial &&
                                i === Math.min(2, demais.length - 1) && (
                                    <li>{cardSocial}</li>
                                )}
                        </Fragment>
                    );
                })}
            </ul>
            {cardSocial && demais.length === 0 && cardSocial}
        </>
    );
}

/** Separa os eventos da cidade escolhida dos que estão no raio dela, em cidades vizinhas. */
function DivisoriaVizinhas({
    cidade,
    raioKm,
}: {
    cidade: string;
    raioKm: number | undefined;
}) {
    return (
        <div role="separator" className="px-2 pt-8 pb-2">
            <div className="flex items-center gap-3">
                <span className="h-px flex-1 bg-border" />
                <span className="flex items-center gap-1.5 text-xs font-semibold tracking-wide text-muted uppercase">
                    <Navigation className="size-3.5 text-primary" />
                    Perto de {cidade}
                </span>
                <span className="h-px flex-1 bg-border" />
            </div>
            <p className="mt-1 text-center text-xs text-muted">
                {raioKm
                    ? `Em cidades vizinhas, até ${raioKm} km`
                    : 'Em cidades vizinhas'}
            </p>
        </div>
    );
}

function Chip({
    ativo,
    onClick,
    children,
}: {
    ativo: boolean;
    onClick: () => void;
    children: string;
}) {
    return (
        <button
            type="button"
            aria-pressed={ativo}
            onClick={() => {
                vibrar(6);
                onClick();
            }}
            className={cn(
                'min-h-9 shrink-0 rounded-full border px-3.5 text-sm font-medium transition-colors',
                ativo
                    ? 'border-primary bg-primary/15 text-primary'
                    : 'border-border text-muted active:bg-surface',
            )}
        >
            {children}
        </button>
    );
}

/** Convite para bares, produtores e público mandarem eventos que ainda não estão na agenda. */
function ConviteDivulgar() {
    return (
        <Link
            to={rotas.divulgar}
            className="mx-2 mb-8 flex min-h-11 items-center justify-center gap-2 rounded-2xl border border-dashed border-border px-4 py-3 text-sm font-medium text-muted active:bg-surface"
        >
            <Megaphone className="size-4 shrink-0" />
            Sabe de um evento que não está aqui? Divulgue
        </Link>
    );
}
