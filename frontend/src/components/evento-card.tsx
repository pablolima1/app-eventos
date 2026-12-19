import { MapPin, Store } from 'lucide-react';
import { Link } from 'react-router';
import { AmigosQueVao } from '@/components/amigos-que-vao';
import { CapaEvento, Imagem } from '@/components/imagem';
import { SeloTermometro } from '@/components/termometro';
import {
    acontecendoAgora,
    distancia,
    hora,
    pessoas,
    preco,
    quando,
} from '@/lib/formatters';
import { rotas } from '@/lib/rotas';
import { cn } from '@/lib/utils';

type Props = {
    evento: App.Data.EventoResumoData;
    prioridade?: boolean;
    /** Mostra o selo "Com atração": nas listas em que os locais abertos aparecem junto. */
    comAtracao?: boolean;
};

function SeloAoVivo() {
    return (
        <span className="inline-flex items-center gap-1.5 rounded-full bg-danger px-2 py-0.5 text-[11px] font-bold tracking-wide text-white uppercase">
            <span className="size-1.5 animate-pulse rounded-full bg-white" />
            Agora
        </span>
    );
}

function SeloComAtracao({ className }: { className?: string }) {
    return (
        <span
            className={cn(
                'shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold tracking-wide uppercase',
                className,
            )}
        >
            Com atração
        </span>
    );
}

/** Cidade do evento, discreta: a agenda mistura a cidade escolhida com as vizinhas. */
function SeloCidade({
    cidade,
    className,
}: {
    cidade: string;
    className?: string;
}) {
    return (
        <span
            className={cn(
                'max-w-[45%] shrink-0 truncate rounded-full px-1.5 py-px text-[10px] leading-4 font-medium',
                className,
            )}
        >
            {cidade}
        </span>
    );
}

/** Card grande para eventos em destaque: a capa ocupa a tela, com as informações por cima. */
export function EventoCardDestaque({ evento, prioridade, comAtracao }: Props) {
    const aoVivo = acontecendoAgora(evento.inicia_em, evento.termina_em);
    const valor = preco(evento);

    return (
        <Link
            to={rotas.evento(evento.slug)}
            viewTransition
            className="group relative block overflow-hidden rounded-3xl transition-transform duration-200 active:scale-[0.98]"
        >
            <CapaEvento
                evento={evento}
                sizes="(max-width: 512px) 100vw, 512px"
                prioridade={prioridade}
                className="aspect-[4/5] w-full"
                tamanhoTitulo="text-5xl"
            />
            <div className="absolute inset-0 bg-gradient-to-t from-black/90 via-black/30 to-transparent" />
            <div className="absolute top-3 left-3 flex gap-2">
                <span className="rounded-full bg-black/50 px-2.5 py-1 text-[11px] font-semibold tracking-wide text-white uppercase backdrop-blur-md">
                    Em destaque
                </span>
                {comAtracao && (
                    <SeloComAtracao className="bg-primary px-2.5 py-1 text-white" />
                )}
                {aoVivo && <SeloAoVivo />}
            </div>
            <SeloCidade
                cidade={evento.local.cidade}
                className="absolute top-3 right-3 bg-black/50 px-2.5 py-1 text-[11px] text-white backdrop-blur-md"
            />
            <div className="absolute inset-x-0 bottom-0 p-5">
                <p className="text-sm font-semibold text-primary">
                    {quando(evento.inicia_em)}
                </p>
                <h3 className="mt-1 font-display text-3xl leading-tight font-bold text-balance text-white">
                    {evento.titulo}
                </h3>
                <p className="mt-1.5 flex items-center gap-1 text-sm text-white/80">
                    <MapPin className="size-4 shrink-0" />
                    <span className="truncate">
                        {evento.local.nome}
                        {evento.distancia_m !== null &&
                            ` · ${distancia(evento.distancia_m)}`}
                    </span>
                </p>
                <AmigosQueVao amigos={evento.amigos} claro className="mt-3" />
                <div className="mt-3 flex flex-wrap items-center gap-2 text-xs">
                    <SeloTermometro nota={evento.termometro} />
                    {evento.total_vou > 0 && (
                        <span className="rounded-full bg-white/15 px-2 py-0.5 font-medium text-white backdrop-blur-md">
                            {pessoas(evento.total_vou, 'vai')}
                        </span>
                    )}
                    {valor && (
                        <span className="rounded-full bg-white/15 px-2 py-0.5 font-medium text-white backdrop-blur-md">
                            {valor}
                        </span>
                    )}
                </div>
            </div>
        </Link>
    );
}

/** Card da lista: o flyer em retrato à esquerda, para aparecer inteiro e legível. */
export function EventoCard({ evento, prioridade, comAtracao }: Props) {
    const aoVivo = acontecendoAgora(evento.inicia_em, evento.termina_em);
    const cancelado = evento.status === 'cancelado';
    const valor = preco(evento);

    return (
        <Link
            to={rotas.evento(evento.slug)}
            viewTransition
            className="flex gap-4 rounded-2xl p-2 transition-colors duration-150 active:bg-surface"
        >
            <div className="relative w-24 shrink-0">
                <CapaEvento
                    evento={evento}
                    sizes="96px"
                    prioridade={prioridade}
                    className={cn(
                        'aspect-[4/5] w-full rounded-xl',
                        cancelado && 'opacity-40 grayscale',
                    )}
                    tamanhoTitulo="text-sm"
                />
                {aoVivo && !cancelado && (
                    <span className="absolute -top-1.5 -right-1.5">
                        <SeloAoVivo />
                    </span>
                )}
            </div>
            <div className="flex min-w-0 flex-1 flex-col py-0.5">
                <div className="flex items-center justify-between gap-2">
                    <div className="flex min-w-0 items-center gap-2">
                        <p
                            className={cn(
                                'text-xs font-semibold tracking-wide uppercase',
                                cancelado ? 'text-danger' : 'text-primary',
                            )}
                        >
                            {cancelado ? 'Cancelado' : hora(evento.inicia_em)}
                        </p>
                        {comAtracao && !cancelado && (
                            <SeloComAtracao className="bg-primary/15 px-1.5 py-px text-[10px] text-primary" />
                        )}
                    </div>
                    <SeloCidade
                        cidade={evento.local.cidade}
                        className="bg-surface-2 text-muted"
                    />
                </div>
                <h3
                    className={cn(
                        'mt-0.5 line-clamp-2 text-base leading-snug font-semibold',
                        cancelado && 'line-through opacity-60',
                    )}
                >
                    {evento.titulo}
                </h3>
                <p className="mt-1 truncate text-sm text-muted">
                    {evento.local.nome}
                    {evento.distancia_m !== null &&
                        ` · ${distancia(evento.distancia_m)}`}
                </p>
                <AmigosQueVao amigos={evento.amigos} className="mt-1.5" />
                <div className="mt-auto flex flex-wrap items-center gap-x-3 gap-y-1 pt-2 text-xs text-muted">
                    <SeloTermometro nota={evento.termometro} />
                    {evento.total_vou > 0 && (
                        <span>{pessoas(evento.total_vou, 'vai')}</span>
                    )}
                    {valor && (
                        <span
                            className={cn(
                                valor === 'Grátis' &&
                                    'font-semibold text-success',
                            )}
                        >
                            {valor}
                        </span>
                    )}
                </div>
            </div>
        </Link>
    );
}

/**
 * Linha compacta de um local aberto (horário de funcionamento) na lista de dias: sem flyer, porque
 * cada dia tem vários. Abre a página do horário, com presença, quem vai e público.
 */
export function EventoCardLocal({ evento, prioridade }: Props) {
    const aoVivo = acontecendoAgora(evento.inicia_em, evento.termina_em);
    const horario = evento.termina_em
        ? `${hora(evento.inicia_em)} às ${hora(evento.termina_em)}`
        : `A partir das ${hora(evento.inicia_em)}`;
    const onde = [
        evento.local.bairro,
        evento.distancia_m !== null && distancia(evento.distancia_m),
    ]
        .filter(Boolean)
        .join(' · ');

    return (
        <Link
            to={rotas.evento(evento.slug)}
            viewTransition
            className="flex items-center gap-3 rounded-2xl p-2 transition-colors duration-150 active:bg-surface"
        >
            {evento.capa ? (
                <Imagem
                    imagem={evento.capa}
                    alt=""
                    sizes="56px"
                    prioridade={prioridade}
                    className="size-14 shrink-0 rounded-xl"
                />
            ) : (
                <div className="flex size-14 shrink-0 items-center justify-center rounded-xl bg-surface-2 text-muted">
                    <Store className="size-6" />
                </div>
            )}
            <div className="min-w-0 flex-1">
                <div className="flex items-center justify-between gap-2">
                    <p className="flex min-w-0 items-center gap-2 text-xs font-semibold">
                        {aoVivo ? (
                            <SeloAoVivo />
                        ) : (
                            <span className="tracking-wide text-success uppercase">
                                Aberto
                            </span>
                        )}
                        <span className="truncate text-muted">{horario}</span>
                    </p>
                    <SeloCidade
                        cidade={evento.local.cidade}
                        className="bg-surface-2 text-muted"
                    />
                </div>
                <h3 className="mt-0.5 truncate font-semibold">
                    {evento.local.nome}
                </h3>
                <AmigosQueVao amigos={evento.amigos} className="my-0.5" />
                <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted">
                    {onde && <span className="truncate">{onde}</span>}
                    <SeloTermometro nota={evento.termometro} />
                    {evento.total_vou > 0 && (
                        <span className="font-medium text-foreground">
                            {pessoas(evento.total_vou, 'vai')}
                        </span>
                    )}
                </div>
            </div>
        </Link>
    );
}

export function EventoCardEsqueleto({
    destaque = false,
}: {
    destaque?: boolean;
}) {
    if (destaque) {
        return (
            <div className="aspect-[4/5] w-full animate-pulse rounded-3xl bg-surface" />
        );
    }

    return (
        <div className="flex gap-4 p-2">
            <div className="aspect-[4/5] w-24 shrink-0 animate-pulse rounded-xl bg-surface" />
            <div className="flex flex-1 flex-col gap-2 py-1">
                <div className="h-3 w-12 animate-pulse rounded bg-surface" />
                <div className="h-4 w-4/5 animate-pulse rounded bg-surface" />
                <div className="h-3 w-1/2 animate-pulse rounded bg-surface" />
            </div>
        </div>
    );
}
