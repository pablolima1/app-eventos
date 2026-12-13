import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';

export function EstadoVazio({
    icone: Icone,
    titulo,
    texto,
    children,
}: {
    icone: LucideIcon;
    titulo: string;
    texto?: string;
    children?: ReactNode;
}) {
    return (
        <div className="flex flex-col items-center px-8 py-16 text-center">
            <span className="flex size-16 items-center justify-center rounded-full bg-surface-2">
                <Icone className="size-7 text-muted" />
            </span>
            <h2 className="mt-5 font-display text-xl font-bold">{titulo}</h2>
            {texto && (
                <p className="mt-2 max-w-xs text-sm text-muted">{texto}</p>
            )}
            {children && (
                <div className="mt-6 flex flex-col items-center gap-3">
                    {children}
                </div>
            )}
        </div>
    );
}
