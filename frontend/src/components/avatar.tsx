import { matizDe } from '@/components/imagem';
import { cn } from '@/lib/utils';

export function Avatar({
    nome,
    url,
    semente,
    className,
}: {
    nome: string;
    url: string | null;
    semente: string;
    className?: string;
}) {
    const iniciais = nome
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((parte) => parte[0]?.toUpperCase())
        .join('');

    return url ? (
        <img
            src={url}
            alt=""
            className={cn('size-10 rounded-full object-cover', className)}
            loading="lazy"
        />
    ) : (
        <span
            aria-hidden
            className={cn(
                'flex size-10 items-center justify-center rounded-full text-sm font-bold text-white',
                className,
            )}
            style={{ backgroundColor: `hsl(${matizDe(semente)} 55% 40%)` }}
        >
            {iniciais || '?'}
        </span>
    );
}
