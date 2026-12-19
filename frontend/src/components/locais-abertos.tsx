import {
    AtSign,
    CalendarDays,
    ChevronRight,
    Clock,
    MapPin,
    Navigation,
    Store,
} from 'lucide-react';
import { useState } from 'react';
import { Link } from 'react-router';
import { Imagem } from '@/components/imagem';
import { Painel } from '@/components/painel';
import { distancia, hora } from '@/lib/formatters';
import { diaDaNoite, semana, situacao } from '@/lib/funcionamento';
import { rotas } from '@/lib/rotas';
import { cn, vibrar } from '@/lib/utils';

type LocalAberto = App.Data.LocalAbertoData;

/**
 * "Abertos agora": bares e restaurantes da região pelo horário semanal, sem depender de evento.
 * Fica numa faixa que rola para o lado, para não empurrar os eventos para baixo.
 */
export function LocaisAbertos({ locais }: { locais: LocalAberto[] }) {
    const [aberto, setAberto] = useState<LocalAberto | null>(null);
    const abertosAgora = locais.filter((local) => local.aberto_agora).length;

    if (locais.length === 0) {
        return null;
    }

    return (
        <section aria-labelledby="titulo-abertos" className="pb-4">
            <div className="flex items-baseline justify-between px-2 pb-2">
                <h2
                    id="titulo-abertos"
                    className="font-display text-lg font-bold"
                >
                    {abertosAgora > 0 ? 'Abertos agora' : 'Abrem mais tarde'}
                </h2>
                <p className="text-xs text-muted">
                    {abertosAgora > 0
                        ? `${abertosAgora} ${abertosAgora === 1 ? 'aberto' : 'abertos'}`
                        : 'Bares e restaurantes'}
                </p>
            </div>
            <ul className="-mx-2 sem-barra flex snap-x snap-mandatory gap-3 overflow-x-auto px-4 pb-1">
                {locais.map((local) => (
                    <li
                        key={local.local.slug}
                        className="w-[68%] max-w-64 shrink-0 snap-start"
                    >
                        <CardLocal
                            local={local}
                            onAbrir={() => {
                                vibrar(6);
                                setAberto(local);
                            }}
                        />
                    </li>
                ))}
            </ul>

            <Painel
                aberto={aberto !== null}
                onFechar={() => setAberto(null)}
                titulo={aberto?.local.nome ?? ''}
            >
                {aberto && <FichaLocal local={aberto} />}
            </Painel>
        </section>
    );
}

function Situacao({ local }: { local: LocalAberto }) {
    const { texto, aberto, fechaLogo } = situacao(local);

    return (
        <span
            className={cn(
                'flex items-center gap-1.5 text-xs font-semibold',
                aberto
                    ? fechaLogo
                        ? 'text-warm'
                        : 'text-success'
                    : 'text-muted',
            )}
        >
            <span
                className={cn(
                    'size-1.5 rounded-full',
                    aberto
                        ? fechaLogo
                            ? 'bg-warm'
                            : 'bg-success'
                        : 'bg-muted',
                )}
            />
            {texto}
        </span>
    );
}

function Foto({
    local,
    sizes,
    className,
}: {
    local: App.Data.LocalResumoData;
    sizes: string;
    className: string;
}) {
    if (local.capa) {
        return (
            <Imagem
                imagem={local.capa}
                alt=""
                sizes={sizes}
                className={className}
            />
        );
    }

    return (
        <div
            className={cn(
                'flex items-center justify-center bg-surface-2 text-muted',
                className,
            )}
        >
            <Store className="size-8" />
        </div>
    );
}

function CardLocal({
    local,
    onAbrir,
}: {
    local: LocalAberto;
    onAbrir: () => void;
}) {
    return (
        <button
            type="button"
            onClick={onAbrir}
            className="block h-full w-full overflow-hidden rounded-2xl bg-surface text-left transition-transform duration-150 active:scale-[0.98]"
        >
            <Foto
                local={local.local}
                sizes="256px"
                className="aspect-[16/10] w-full"
            />
            <div className="space-y-1 p-3">
                <Situacao local={local} />
                <h3 className="truncate font-semibold">{local.local.nome}</h3>
                <p className="truncate text-xs text-muted">
                    {[
                        local.local.bairro,
                        local.local.cidade,
                        local.distancia_m !== null &&
                            distancia(local.distancia_m),
                    ]
                        .filter(Boolean)
                        .join(' · ')}
                </p>
                {local.evento_hoje && (
                    <p className="flex items-center gap-1 truncate pt-0.5 text-xs font-medium text-primary">
                        <CalendarDays className="size-3.5 shrink-0" />
                        <span className="truncate">
                            {hora(local.evento_hoje.inicia_em)} ·{' '}
                            {local.evento_hoje.titulo}
                        </span>
                    </p>
                )}
            </div>
        </button>
    );
}

/** Ficha do local no painel que sobe: horário da semana, endereço, Instagram e evento de hoje. */
function FichaLocal({ local }: { local: LocalAberto }) {
    const { local: dados } = local;
    const endereco = [dados.logradouro, dados.numero]
        .filter(Boolean)
        .join(', ');

    return (
        <div className="space-y-5">
            <Foto
                local={dados}
                sizes="(max-width: 512px) 100vw, 512px"
                className="aspect-[16/9] w-full rounded-2xl"
            />

            <Situacao local={local} />

            {local.evento_hoje && (
                <Link
                    to={rotas.evento(local.evento_hoje.slug)}
                    viewTransition
                    className="flex min-h-14 items-center gap-3 rounded-2xl bg-primary/10 px-4 py-3 active:bg-primary/20"
                >
                    <CalendarDays className="size-5 shrink-0 text-primary" />
                    <span className="min-w-0 flex-1">
                        <span className="block text-xs font-semibold text-primary uppercase">
                            Hoje, {hora(local.evento_hoje.inicia_em)}
                        </span>
                        <span className="block truncate font-semibold">
                            {local.evento_hoje.titulo}
                        </span>
                    </span>
                    <ChevronRight className="size-5 text-muted" />
                </Link>
            )}

            <div className="flex gap-3">
                <MapPin className="mt-0.5 size-5 shrink-0 text-muted" />
                <div className="min-w-0 text-sm">
                    <p>
                        {[endereco, dados.bairro, dados.cidade]
                            .filter(Boolean)
                            .join(' · ')}
                    </p>
                    <a
                        href={`https://www.google.com/maps/dir/?api=1&destination=${dados.latitude},${dados.longitude}`}
                        target="_blank"
                        rel="noreferrer"
                        className="mt-1.5 flex min-h-11 items-center gap-1 font-semibold text-primary"
                    >
                        <Navigation className="size-4" /> Como chegar
                    </a>
                </div>
            </div>

            <div className="flex gap-3">
                <Clock className="mt-0.5 size-5 shrink-0 text-muted" />
                <div className="min-w-0 flex-1">
                    <dl className="space-y-1 text-sm">
                        {semana(local.horarios, diaDaNoite()).map((dia) => (
                            <div
                                key={dia.nome}
                                className={cn(
                                    'flex justify-between gap-4',
                                    dia.hoje
                                        ? 'font-semibold text-foreground'
                                        : 'text-muted',
                                )}
                            >
                                <dt>{dia.nome}</dt>
                                <dd className="text-right">{dia.texto}</dd>
                            </div>
                        ))}
                    </dl>
                    <p className="mt-2 text-xs text-muted">
                        Horário informado pelo local. Pode mudar em feriados.
                    </p>
                </div>
            </div>

            {dados.instagram && (
                <a
                    href={`https://www.instagram.com/${dados.instagram}/`}
                    target="_blank"
                    rel="noreferrer"
                    className="flex min-h-11 items-center gap-3 text-sm font-semibold"
                >
                    <AtSign className="size-5 text-muted" />
                    {dados.instagram}
                </a>
            )}
        </div>
    );
}
