import { Avatar } from '@/components/avatar';
import { amigosVao } from '@/lib/formatters';
import { cn } from '@/lib/utils';

/**
 * "Ana e mais 2 amigos vão", com os avatares sobrepostos. Só aparece logado e com algum amigo
 * indo (a API manda `amigos` só com login). `claro` é para cima de foto escura.
 */
export function AmigosQueVao({
    amigos,
    claro = false,
    className,
}: {
    amigos: App.Data.AmigosQueVaoData | null;
    claro?: boolean;
    className?: string;
}) {
    if (!amigos || amigos.total === 0) {
        return null;
    }

    return (
        <p
            className={cn(
                'flex min-w-0 items-center gap-1.5 text-xs font-semibold',
                claro ? 'text-white' : 'text-foreground',
                className,
            )}
        >
            <span className="flex shrink-0 -space-x-1.5">
                {amigos.pessoas.map((pessoa) => (
                    <Avatar
                        key={pessoa.public_id}
                        nome={pessoa.nome}
                        url={pessoa.avatar_url}
                        semente={pessoa.public_id}
                        className={cn(
                            'size-5 text-[8px] ring-2',
                            claro ? 'ring-black/60' : 'ring-background',
                        )}
                    />
                ))}
            </span>
            <span className="truncate">
                {amigosVao(
                    amigos.pessoas.map((pessoa) => pessoa.nome),
                    amigos.total,
                )}
            </span>
        </p>
    );
}
