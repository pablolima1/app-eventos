import { forwardRef } from 'react';
import type { ButtonHTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

type Variante = 'primario' | 'secundario' | 'fantasma' | 'contorno';
type Tamanho = 'md' | 'lg' | 'icone';

const variantes: Record<Variante, string> = {
    primario:
        'bg-primary text-primary-foreground shadow-[0_8px_24px_-8px] shadow-primary/60 active:brightness-95',
    secundario: 'bg-surface-2 text-foreground active:bg-border',
    fantasma: 'bg-transparent text-foreground active:bg-surface-2',
    contorno:
        'border border-border bg-transparent text-foreground active:bg-surface-2',
};

const tamanhos: Record<Tamanho, string> = {
    md: 'min-h-11 rounded-xl px-4 text-sm',
    lg: 'min-h-14 rounded-2xl px-6 text-base',
    icone: 'size-11 rounded-full',
};

type Props = ButtonHTMLAttributes<HTMLButtonElement> & {
    variante?: Variante;
    tamanho?: Tamanho;
    carregando?: boolean;
};

export const Botao = forwardRef<HTMLButtonElement, Props>(function Botao(
    {
        variante = 'primario',
        tamanho = 'md',
        carregando = false,
        className,
        children,
        disabled,
        ...props
    },
    ref,
) {
    return (
        <button
            ref={ref}
            disabled={disabled || carregando}
            className={cn(
                'inline-flex items-center justify-center gap-2 font-semibold transition-[transform,filter,background-color] duration-150 select-none active:scale-[0.97] disabled:opacity-50 disabled:active:scale-100',
                variantes[variante],
                tamanhos[tamanho],
                className,
            )}
            {...props}
        >
            {carregando ? <Girando /> : children}
        </button>
    );
});

export function Girando({ className }: { className?: string }) {
    return (
        <span
            aria-label="Carregando"
            className={cn(
                'size-5 animate-spin rounded-full border-2 border-current border-t-transparent',
                className,
            )}
        />
    );
}
