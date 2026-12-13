import { ChevronsRight } from 'lucide-react';
import { animate, motion, useMotionValue, useTransform } from 'motion/react';
import { useEffect, useLayoutEffect, useRef, useState } from 'react';
import type { KeyboardEvent } from 'react';
import { Girando } from '@/components/botao';
import { cn, vibrar } from '@/lib/utils';

type Props = {
    rotulo: string;
    onConfirmar: () => void;
    carregando?: boolean;
    className?: string;
};

const ALCA = 56;
const MARGEM = 4;
/** Fração do trilho que precisa ser arrastada para confirmar. */
const LIMIAR = 0.82;

/**
 * "Arraste para confirmar": evita confirmação sem querer ao rolar a tela e dá a sensação de compromisso.
 * Toque sem arrastar faz a alça "dar uma dica" do gesto. Pelo teclado, Enter ou espaço confirmam.
 */
export function ArrastarParaConfirmar({
    rotulo,
    onConfirmar,
    carregando = false,
    className,
}: Props) {
    const trilho = useRef<HTMLDivElement>(null);
    const [maximo, setMaximo] = useState(0);
    const x = useMotionValue(0);
    const passouDaMetade = useRef(false);

    useLayoutEffect(() => {
        const elemento = trilho.current;

        if (!elemento) {
            return;
        }

        const medir = () =>
            setMaximo(Math.max(0, elemento.clientWidth - ALCA - MARGEM * 2));
        medir();

        const observador = new ResizeObserver(medir);
        observador.observe(elemento);

        return () => observador.disconnect();
    }, []);

    // Depois de um erro (carregando volta a falso), a alça volta ao começo.
    useEffect(() => {
        if (!carregando) {
            void animate(x, 0, { type: 'spring', stiffness: 400, damping: 30 });
        }
    }, [carregando, x]);

    const larguraPreenchida = useTransform(x, (valor) => valor + ALCA + MARGEM);
    const opacidadeTexto = useTransform(
        x,
        [0, Math.max(1, maximo * 0.55)],
        [1, 0],
    );

    const confirmar = () => {
        vibrar(25);
        void animate(x, maximo, {
            type: 'spring',
            stiffness: 500,
            damping: 40,
        });
        onConfirmar();
    };

    const dica = () => {
        if (carregando) {
            return;
        }

        void animate(x, [0, Math.min(48, maximo), 0], {
            duration: 0.6,
            ease: 'easeInOut',
        });
    };

    const teclado = (event: KeyboardEvent) => {
        if (!carregando && (event.key === 'Enter' || event.key === ' ')) {
            event.preventDefault();
            confirmar();
        }
    };

    return (
        <div
            ref={trilho}
            className={cn(
                'relative h-16 overflow-hidden rounded-full bg-surface-2 select-none',
                className,
            )}
            style={{ padding: MARGEM }}
        >
            <motion.div
                aria-hidden
                className="absolute inset-y-0 left-0 rounded-full bg-gradient-to-r from-primary/30 to-primary/60"
                style={{ width: larguraPreenchida }}
            />

            <motion.span
                aria-hidden
                className="pointer-events-none absolute inset-0 flex items-center justify-center pl-12 text-base font-semibold"
                style={{ opacity: opacidadeTexto }}
            >
                <span className="animate-brilho bg-[linear-gradient(90deg,var(--color-muted)_0%,var(--color-foreground)_50%,var(--color-muted)_100%)] bg-[length:200%_100%] bg-clip-text text-transparent">
                    {rotulo}
                </span>
            </motion.span>

            <motion.button
                type="button"
                role="button"
                aria-label={rotulo}
                className="relative z-10 flex items-center justify-center rounded-full bg-primary text-primary-foreground shadow-[0_6px_20px_-4px] shadow-primary/70"
                style={{ x, width: ALCA, height: ALCA, touchAction: 'none' }}
                drag={carregando ? false : 'x'}
                dragConstraints={{ left: 0, right: maximo }}
                dragElastic={0.04}
                dragMomentum={false}
                whileTap={{ scale: 0.94 }}
                onTap={() => {
                    if (x.get() < 4) {
                        dica();
                    }
                }}
                onDrag={() => {
                    const metade = x.get() > maximo / 2;

                    if (metade !== passouDaMetade.current) {
                        passouDaMetade.current = metade;
                        vibrar(8);
                    }
                }}
                onDragEnd={() => {
                    passouDaMetade.current = false;

                    if (x.get() >= maximo * LIMIAR) {
                        confirmar();
                    } else {
                        void animate(x, 0, {
                            type: 'spring',
                            stiffness: 400,
                            damping: 30,
                        });
                    }
                }}
                onKeyDown={teclado}
            >
                {carregando ? (
                    <Girando />
                ) : (
                    <ChevronsRight className="size-7" strokeWidth={2.4} />
                )}
            </motion.button>
        </div>
    );
}
