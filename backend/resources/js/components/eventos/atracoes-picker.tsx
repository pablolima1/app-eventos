import { ArrowDown, ArrowUp, Plus, Search, X } from 'lucide-react';
import { useMemo, useState } from 'react';
import AtracaoController from '@/actions/App/Http/Controllers/AtracaoController';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { SelectOption } from '@/types';

type Props = {
    id: string;
    options: SelectOption[];
    /** IDs na ordem de apresentação. */
    value: number[];
    onChange: (ids: number[]) => void;
};

const MAX_SUGESTOES = 8;

/**
 * Escolhe as atrações do evento e a ordem de apresentação: busca para adicionar, setas para reordenar.
 */
export function AtracoesPicker({ id, options, value, onChange }: Props) {
    const [busca, setBusca] = useState('');
    const nomes = useMemo(
        () =>
            new Map(
                options.map((option) => [Number(option.value), option.label]),
            ),
        [options],
    );
    const termo = busca.trim().toLowerCase();
    const sugestoes = termo
        ? options
              .filter(
                  (option) =>
                      !value.includes(Number(option.value)) &&
                      option.label.toLowerCase().includes(termo),
              )
              .slice(0, MAX_SUGESTOES)
        : [];

    const mover = (indice: number, delta: number) => {
        const proximo = [...value];
        const [item] = proximo.splice(indice, 1);
        proximo.splice(indice + delta, 0, item);
        onChange(proximo);
    };

    return (
        <div className="grid gap-3">
            {value.length > 0 && (
                <ol className="grid gap-2">
                    {value.map((atracaoId, indice) => (
                        <li
                            key={atracaoId}
                            className="flex items-center gap-2 rounded-md border px-3 py-1"
                        >
                            <span className="w-5 text-sm text-muted-foreground tabular-nums">
                                {indice + 1}.
                            </span>
                            <span className="min-w-0 flex-1 truncate">
                                {nomes.get(atracaoId) ?? `#${atracaoId}`}
                            </span>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                disabled={indice === 0}
                                onClick={() => mover(indice, -1)}
                                aria-label="Subir"
                            >
                                <ArrowUp />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                disabled={indice === value.length - 1}
                                onClick={() => mover(indice, 1)}
                                aria-label="Descer"
                            >
                                <ArrowDown />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                onClick={() =>
                                    onChange(
                                        value.filter(
                                            (item) => item !== atracaoId,
                                        ),
                                    )
                                }
                                aria-label={`Remover ${nomes.get(atracaoId) ?? ''}`}
                            >
                                <X />
                            </Button>
                        </li>
                    ))}
                </ol>
            )}

            <div className="relative">
                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                <Input
                    id={id}
                    type="search"
                    inputMode="search"
                    value={busca}
                    onChange={(event) => setBusca(event.target.value)}
                    placeholder="Buscar atração para adicionar"
                    className="pl-9"
                />
            </div>

            {termo !== '' && (
                <div className="flex flex-wrap gap-2">
                    {sugestoes.map((option) => (
                        <Button
                            key={option.value}
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => {
                                onChange([...value, Number(option.value)]);
                                setBusca('');
                            }}
                        >
                            <Plus />
                            {option.label}
                        </Button>
                    ))}
                    {sugestoes.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            Nenhuma atração encontrada.{' '}
                            <a
                                href={AtracaoController.create().url}
                                target="_blank"
                                rel="noreferrer"
                                className="underline"
                            >
                                Cadastrar atração
                            </a>{' '}
                            (depois recarregue esta página).
                        </p>
                    )}
                </div>
            )}
        </div>
    );
}
