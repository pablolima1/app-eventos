import { useId } from 'react';
import type { InputHTMLAttributes, ReactNode } from 'react';
import { cn } from '@/lib/utils';

type Props = InputHTMLAttributes<HTMLInputElement> & {
    rotulo: string;
    erro?: string;
    dica?: ReactNode;
};

export function Campo({ rotulo, erro, dica, className, ...props }: Props) {
    const id = useId();

    return (
        <div className="space-y-1.5">
            <label htmlFor={id} className="text-sm font-semibold">
                {rotulo}
            </label>
            <input
                id={id}
                aria-invalid={erro ? true : undefined}
                aria-describedby={erro || dica ? `${id}-ajuda` : undefined}
                className={cn(
                    'block min-h-14 w-full rounded-2xl border border-border bg-surface px-4 text-base text-foreground placeholder:text-muted/70 focus:border-primary focus:outline-none aria-invalid:border-danger',
                    className,
                )}
                {...props}
            />
            {(erro || dica) && (
                <p
                    id={`${id}-ajuda`}
                    className={cn(
                        'text-sm',
                        erro ? 'text-danger' : 'text-muted',
                    )}
                >
                    {erro ?? dica}
                </p>
            )}
        </div>
    );
}
