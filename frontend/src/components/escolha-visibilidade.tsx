import { Check } from 'lucide-react';
import { OPCOES_VISIBILIDADE } from '@/lib/visibilidade';
import { cn, vibrar } from '@/lib/utils';

export function EscolhaVisibilidade({
    valor,
    onEscolher,
}: {
    valor: App.Enums.Visibilidade;
    onEscolher: (valor: App.Enums.Visibilidade) => void;
}) {
    return (
        <ul role="radiogroup" className="space-y-2">
            {OPCOES_VISIBILIDADE.map(
                ({ valor: opcao, rotulo, descricao, icone: Icone }) => {
                    const ativa = opcao === valor;

                    return (
                        <li key={opcao}>
                            <button
                                type="button"
                                role="radio"
                                aria-checked={ativa}
                                onClick={() => {
                                    vibrar(6);
                                    onEscolher(opcao);
                                }}
                                className={cn(
                                    'flex w-full items-center gap-3 rounded-2xl border p-3.5 text-left transition-colors',
                                    ativa
                                        ? 'border-primary bg-primary/10'
                                        : 'border-border active:bg-surface-2',
                                )}
                            >
                                <Icone
                                    className={cn(
                                        'size-5 shrink-0',
                                        ativa ? 'text-primary' : 'text-muted',
                                    )}
                                />
                                <span className="flex-1">
                                    <span className="block font-semibold">
                                        {rotulo}
                                    </span>
                                    <span className="block text-sm text-muted">
                                        {descricao}
                                    </span>
                                </span>
                                {ativa && (
                                    <Check className="size-5 shrink-0 text-primary" />
                                )}
                            </button>
                        </li>
                    );
                },
            )}
        </ul>
    );
}
