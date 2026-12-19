import { CalendarDays, Store } from 'lucide-react';
import { Link } from 'react-router';
import { AmigosQueVao } from '@/components/amigos-que-vao';
import { Imagem } from '@/components/imagem';
import { SeloTermometro } from '@/components/termometro';
import { distancia, hora, pessoas } from '@/lib/formatters';
import { situacao } from '@/lib/funcionamento';
import { rotas } from '@/lib/rotas';
import { cn } from '@/lib/utils';

type LocalAberto = App.Data.LocalAbertoData;

/**
 * "Abertos agora": bares e restaurantes da região pelo horário semanal, sem depender de evento.
 * Cada card abre a noite do local (presença, quem vai, público), ou o evento especial que a
 * ocupou. Fica numa faixa que rola para o lado, para não empurrar os eventos para baixo.
 */
export function LocaisAbertos({ locais }: { locais: LocalAberto[] }) {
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
                        key={local.evento.slug}
                        className="w-[68%] max-w-64 shrink-0 snap-start"
                    >
                        <CardLocal local={local} />
                    </li>
                ))}
            </ul>
        </section>
    );
}

/** Situação pelo horário: "Aberto até 2h", "Fecha em 40 min" ou "Abre às 19h". */
function SituacaoDoLocal({ local }: { local: LocalAberto }) {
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

function CardLocal({ local }: { local: LocalAberto }) {
    const { evento } = local;

    return (
        <Link
            to={rotas.evento(evento.slug)}
            viewTransition
            className="block h-full overflow-hidden rounded-2xl bg-surface transition-transform duration-150 active:scale-[0.98]"
        >
            {evento.local.capa ? (
                <Imagem
                    imagem={evento.local.capa}
                    alt=""
                    sizes="256px"
                    className="aspect-[16/10] w-full"
                />
            ) : (
                <div className="flex aspect-[16/10] w-full items-center justify-center bg-surface-2 text-muted">
                    <Store className="size-8" />
                </div>
            )}
            <div className="space-y-1 p-3">
                <SituacaoDoLocal local={local} />
                <h3 className="truncate font-semibold">{evento.local.nome}</h3>
                <p className="truncate text-xs text-muted">
                    {[
                        evento.local.bairro,
                        evento.local.cidade,
                        local.distancia_m !== null &&
                            distancia(local.distancia_m),
                    ]
                        .filter(Boolean)
                        .join(' · ')}
                </p>
                {evento.tipo === 'especial' && (
                    <p className="flex items-center gap-1 truncate pt-0.5 text-xs font-medium text-primary">
                        <CalendarDays className="size-3.5 shrink-0" />
                        <span className="truncate">
                            {hora(evento.inicia_em)} · {evento.titulo}
                        </span>
                    </p>
                )}
                <AmigosQueVao amigos={evento.amigos} className="pt-1" />
                <div className="flex flex-wrap items-center gap-x-3 gap-y-1 pt-1 text-xs text-muted">
                    <SeloTermometro nota={evento.termometro} />
                    {evento.total_vou > 0 && (
                        <span>{pessoas(evento.total_vou, 'vai')}</span>
                    )}
                </div>
            </div>
        </Link>
    );
}
