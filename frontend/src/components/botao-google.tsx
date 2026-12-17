import { useEffect, useRef, useState } from 'react';
import { carregarGoogle, GOOGLE_CLIENT_ID } from '@/lib/google';
import { cn } from '@/lib/utils';

type Props = {
    /** Recebe o ID token do Google para mandar à API. */
    onCredencial: (idToken: string) => void;
    /** Enquanto bloqueado, o toque no botão chama onBloqueado (ex.: falta marcar os termos). */
    bloqueado?: boolean;
    onBloqueado?: () => void;
    className?: string;
};

/**
 * Botão oficial "Continuar com o Google", desenhado pelo próprio Google (exigência da marca).
 * Vem com a divisória "ou" embaixo. Nada aparece sem VITE_GOOGLE_CLIENT_ID nem se o script do
 * Google não carregar.
 */
export function BotaoGoogle({
    onCredencial,
    bloqueado = false,
    onBloqueado,
    className,
}: Props) {
    const alvo = useRef<HTMLDivElement>(null);
    const callback = useRef(onCredencial);
    const [falhou, setFalhou] = useState(false);

    useEffect(() => {
        callback.current = onCredencial;
    }, [onCredencial]);

    useEffect(() => {
        if (!GOOGLE_CLIENT_ID) {
            return;
        }

        let ativo = true;

        carregarGoogle()
            .then((google) => {
                const elemento = alvo.current;

                if (!ativo || !elemento) {
                    return;
                }

                google.initialize({
                    client_id: GOOGLE_CLIENT_ID,
                    callback: ({ credential }) => {
                        if (credential) {
                            callback.current(credential);
                        }
                    },
                    ux_mode: 'popup',
                    use_fedcm_for_button: true,
                });
                google.renderButton(elemento, {
                    type: 'standard',
                    // Branco: é o que o Google indica para fundo escuro e destaca bem no tema do app.
                    theme: 'outline',
                    size: 'large',
                    text: 'continue_with',
                    shape: 'pill',
                    logo_alignment: 'center',
                    // O Google aceita de 200 a 400px.
                    width: Math.min(400, Math.max(200, elemento.offsetWidth)),
                    locale: 'pt-BR',
                });
            })
            .catch(() => {
                if (ativo) {
                    setFalhou(true);
                }
            });

        return () => {
            ativo = false;
        };
    }, []);

    if (!GOOGLE_CLIENT_ID || falhou) {
        return null;
    }

    return (
        <div className={cn('space-y-6', className)}>
            <div className="relative">
                {/*
                 * O botão vem num iframe de tema claro. Com o `color-scheme: dark` do app, o navegador
                 * pinta um fundo opaco atrás do iframe (o "quadrado" em volta do botão redondo).
                 * Com o mesmo esquema no contêiner, o fundo fica transparente.
                 */}
                <div
                    ref={alvo}
                    style={{ colorScheme: 'light' }}
                    className={cn(
                        'flex min-h-11 w-full items-center justify-center transition-opacity',
                        bloqueado && 'opacity-60',
                    )}
                />
                {bloqueado && (
                    <button
                        type="button"
                        aria-label="Continuar com o Google"
                        onClick={onBloqueado}
                        className="absolute inset-0 rounded-full"
                    />
                )}
            </div>
            <div className="flex items-center gap-3 text-sm text-muted">
                <span className="h-px flex-1 bg-border" />
                ou
                <span className="h-px flex-1 bg-border" />
            </div>
        </div>
    );
}
