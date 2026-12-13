import { AnimatePresence, motion } from 'motion/react';
import { useEffect, useId, useRef } from 'react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type Props = {
    aberto: boolean;
    onFechar: () => void;
    titulo: string;
    children: ReactNode;
    className?: string;
};

/**
 * Painel que sobe de baixo (bottom sheet). Fecha arrastando para baixo, tocando fora ou com Esc.
 */
export function Painel({
    aberto,
    onFechar,
    titulo,
    children,
    className,
}: Props) {
    const idTitulo = useId();
    const painel = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (!aberto) {
            return;
        }

        const anterior =
            document.activeElement instanceof HTMLElement
                ? document.activeElement
                : null;
        const overflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        painel.current?.focus();

        const tecla = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                onFechar();
            }
        };
        window.addEventListener('keydown', tecla);

        return () => {
            document.body.style.overflow = overflow;
            window.removeEventListener('keydown', tecla);
            anterior?.focus();
        };
    }, [aberto, onFechar]);

    return (
        <AnimatePresence>
            {aberto && (
                <div className="fixed inset-0 z-50 flex items-end justify-center">
                    <motion.div
                        className="absolute inset-0 bg-black/60 backdrop-blur-sm"
                        initial={{ opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={{ opacity: 0 }}
                        onClick={onFechar}
                    />
                    <motion.div
                        ref={painel}
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby={idTitulo}
                        tabIndex={-1}
                        className={cn(
                            'relative max-h-[88svh] w-full max-w-lg overflow-y-auto rounded-t-3xl border-t border-border bg-surface pb-safe outline-none',
                            className,
                        )}
                        initial={{ y: '100%' }}
                        animate={{ y: 0 }}
                        exit={{ y: '100%' }}
                        transition={{
                            type: 'spring',
                            stiffness: 420,
                            damping: 40,
                        }}
                        drag="y"
                        dragConstraints={{ top: 0, bottom: 0 }}
                        dragElastic={{ top: 0, bottom: 0.6 }}
                        onDragEnd={(_, info) => {
                            if (info.offset.y > 100 || info.velocity.y > 500) {
                                onFechar();
                            }
                        }}
                    >
                        <div className="sticky top-0 z-10 bg-surface px-5 pt-3 pb-2">
                            <div className="mx-auto h-1.5 w-10 rounded-full bg-border" />
                            <h2
                                id={idTitulo}
                                className="mt-4 font-display text-xl font-bold"
                            >
                                {titulo}
                            </h2>
                        </div>
                        <div className="px-5 pt-2 pb-6">{children}</div>
                    </motion.div>
                </div>
            )}
        </AnimatePresence>
    );
}
