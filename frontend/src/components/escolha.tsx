import type { ReactNode } from 'react';
import { cn, vibrar } from '@/lib/utils';

/** Grupo de opções com rótulo, dica e erro (fieldset acessível). */
export function Grupo({
    rotulo,
    dica,
    erro,
    children,
}: {
    rotulo: string;
    dica?: string;
    erro?: string;
    children: ReactNode;
}) {
    return (
        <fieldset className="space-y-2.5">
            <legend className="text-sm font-semibold">{rotulo}</legend>
            {children}
            {(erro || dica) && (
                <p
                    className={cn(
                        'text-sm',
                        erro ? 'text-danger' : 'text-muted',
                    )}
                >
                    {erro ?? dica}
                </p>
            )}
        </fieldset>
    );
}

/** Opção em pílula, marcada com aria-pressed. */
export function Opcao({
    ativa,
    onClick,
    children,
}: {
    ativa: boolean;
    onClick: () => void;
    children: string;
}) {
    return (
        <button
            type="button"
            aria-pressed={ativa}
            onClick={() => {
                vibrar(6);
                onClick();
            }}
            className={cn(
                'min-h-11 rounded-full border px-4 text-sm font-medium transition-colors',
                ativa
                    ? 'border-primary bg-primary/15 text-primary'
                    : 'border-border active:bg-surface',
            )}
        >
            {children}
        </button>
    );
}
