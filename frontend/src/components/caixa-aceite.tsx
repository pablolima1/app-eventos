import { Check } from 'lucide-react';
import { Link } from 'react-router';
import { rotas } from '@/lib/rotas';
import { cn, vibrar } from '@/lib/utils';

type Props = {
    marcada: boolean;
    onMudar: (marcada: boolean) => void;
};

/**
 * "Tenho 18 anos ou mais e aceito os termos": a caixa precisa ser marcada de propósito (LGPD).
 */
export function CaixaAceite({ marcada, onMudar }: Props) {
    return (
        <label className="flex min-h-11 cursor-pointer items-start gap-3 text-sm text-muted">
            <input
                type="checkbox"
                className="peer sr-only"
                checked={marcada}
                onChange={(event) => {
                    vibrar(6);
                    onMudar(event.target.checked);
                }}
            />
            <span
                aria-hidden
                className={cn(
                    'mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-lg border-2 transition-colors peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary',
                    marcada
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'border-border',
                )}
            >
                {marcada && <Check className="size-4" strokeWidth={3} />}
            </span>
            <span>
                Tenho 18 anos ou mais e li e aceito os{' '}
                <Link
                    to={rotas.termos}
                    className="font-semibold text-foreground underline"
                >
                    Termos de Uso
                </Link>{' '}
                e a{' '}
                <Link
                    to={rotas.privacidade}
                    className="font-semibold text-foreground underline"
                >
                    Política de Privacidade
                </Link>
                .
            </span>
        </label>
    );
}
