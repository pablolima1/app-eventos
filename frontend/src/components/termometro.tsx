import { Flame, Snowflake, Users } from 'lucide-react';
import { faixaTermometro } from '@/lib/formatters';
import { cn } from '@/lib/utils';

const estilos = {
    1: { classe: 'bg-cool/15 text-cool', icone: Snowflake },
    2: { classe: 'bg-warm/15 text-warm', icone: Users },
    3: { classe: 'bg-primary/15 text-primary', icone: Flame },
} as const;

/** Selo compacto do termômetro ("Vai lotar"). Não aparece enquanto não há nota. */
export function SeloTermometro({
    nota,
    className,
}: {
    nota: number | null;
    className?: string;
}) {
    const faixa = faixaTermometro(nota);

    if (!faixa) {
        return null;
    }

    const { classe, icone: Icone } = estilos[faixa.nivel];

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold',
                classe,
                className,
            )}
        >
            <Icone
                className={cn('size-3.5', faixa.nivel === 3 && 'animate-pulse')}
            />
            {faixa.rotulo}
        </span>
    );
}

/**
 * Barra do termômetro na página do evento, de "tranquilo" (frio) a "vai lotar" (quente).
 */
export function BarraTermometro({ nota }: { nota: number | null }) {
    const faixa = faixaTermometro(nota);

    return (
        <div>
            <div className="flex items-baseline justify-between">
                <span className="font-display text-2xl font-bold">
                    {faixa ? faixa.rotulo : 'Esquentando'}
                </span>
                {nota !== null && (
                    <span className="text-sm text-muted tabular-nums">
                        {nota}/100
                    </span>
                )}
            </div>
            <div className="relative mt-3 h-2.5 rounded-full bg-gradient-to-r from-cool via-warm to-primary">
                {nota !== null && (
                    <span
                        className="absolute top-1/2 size-5 -translate-x-1/2 -translate-y-1/2 rounded-full border-[3px] border-background bg-foreground shadow-lg"
                        style={{ left: `${Math.min(100, Math.max(0, nota))}%` }}
                    />
                )}
            </div>
            <div className="mt-2 flex justify-between text-xs text-muted">
                <span>Tranquilo</span>
                <span>Movimentado</span>
                <span>Vai lotar</span>
            </div>
            {nota === null && (
                <p className="mt-3 text-sm text-muted">
                    O termômetro aparece conforme as pessoas confirmam e veem o
                    evento.
                </p>
            )}
        </div>
    );
}
