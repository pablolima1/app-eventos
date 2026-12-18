import { ZoomIn, ZoomOut } from 'lucide-react';
import { motion } from 'motion/react';
import { useEffect, useId, useMemo, useRef, useState } from 'react';
import type { KeyboardEvent, PointerEvent } from 'react';
import { Botao } from '@/components/botao';
import {
    aproximarEnquadramento,
    enquadramentoInicial,
    ladoVisivel,
    moverEnquadramento,
    recorteDoEnquadramento,
    zoomMaximo,
} from '@/lib/foto';
import type { Enquadramento, Recorte } from '@/lib/foto';

type Props = {
    foto: ImageBitmap;
    onCancelar: () => void;
    onConfirmar: (recorte: Recorte) => void;
};

type Ponto = { x: number; y: number };

function distancia(a: Ponto, b: Ponto): number {
    return Math.hypot(a.x - b.x, a.y - b.y);
}

function meio(a: Ponto, b: Ponto): Ponto {
    return { x: (a.x + b.x) / 2, y: (a.y + b.y) / 2 };
}

/**
 * Tela cheia para escolher o pedaço da foto do perfil: arrastar posiciona, pinça (ou a roda do
 * mouse, ou a barra) aproxima. O círculo mostra como a foto aparece no app.
 */
export function AjustarFoto({ foto, onCancelar, onConfirmar }: Props) {
    const idTitulo = useId();
    const tamanho = useMemo(
        () => ({ largura: foto.width, altura: foto.height }),
        [foto],
    );
    const maximo = zoomMaximo(tamanho);
    const [enquadramento, setEnquadramento] = useState<Enquadramento>(() =>
        enquadramentoInicial(tamanho),
    );
    const quadro = useRef<HTMLDivElement>(null);
    const canvas = useRef<HTMLCanvasElement>(null);
    const [lado, setLado] = useState(0);
    const dedos = useRef(new Map<number, Ponto>());

    /** Posição do ponteiro em frações do quadro, a partir do centro (-0,5 a 0,5). */
    const relativo = (ponto: Ponto): Ponto => {
        const caixa = quadro.current?.getBoundingClientRect();

        if (!caixa || caixa.width === 0) {
            return { x: 0, y: 0 };
        }

        return {
            x: (ponto.x - caixa.left) / caixa.width - 0.5,
            y: (ponto.y - caixa.top) / caixa.height - 0.5,
        };
    };

    useEffect(() => {
        const elemento = quadro.current;

        if (!elemento) {
            return;
        }

        const observador = new ResizeObserver(() =>
            setLado(elemento.clientWidth),
        );
        observador.observe(elemento);

        // A roda do mouse precisa de listener não passivo para não rolar a página.
        const roda = (event: WheelEvent) => {
            event.preventDefault();
            const caixa = elemento.getBoundingClientRect();
            const fator = Math.exp(-event.deltaY / 400);
            setEnquadramento((atual) =>
                aproximarEnquadramento(
                    tamanho,
                    atual,
                    atual.zoom * fator,
                    (event.clientX - caixa.left) / caixa.width - 0.5,
                    (event.clientY - caixa.top) / caixa.height - 0.5,
                ),
            );
        };
        elemento.addEventListener('wheel', roda, { passive: false });

        return () => {
            observador.disconnect();
            elemento.removeEventListener('wheel', roda);
        };
    }, [tamanho]);

    useEffect(() => {
        const overflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        const tecla = (event: globalThis.KeyboardEvent) => {
            if (event.key === 'Escape') {
                onCancelar();
            }
        };
        window.addEventListener('keydown', tecla);

        return () => {
            document.body.style.overflow = overflow;
            window.removeEventListener('keydown', tecla);
        };
    }, [onCancelar]);

    useEffect(() => {
        const elemento = canvas.current;
        const contexto = elemento?.getContext('2d');

        if (!elemento || !contexto || lado === 0) {
            return;
        }

        const pixels = Math.round(lado * window.devicePixelRatio);

        if (elemento.width !== pixels) {
            elemento.width = pixels;
            elemento.height = pixels;
        }

        const visivel = ladoVisivel(tamanho, enquadramento.zoom);
        contexto.imageSmoothingQuality = 'high';
        contexto.drawImage(
            foto,
            enquadramento.centroX - visivel / 2,
            enquadramento.centroY - visivel / 2,
            visivel,
            visivel,
            0,
            0,
            pixels,
            pixels,
        );
    }, [foto, tamanho, enquadramento, lado]);

    const tocar = (event: PointerEvent<HTMLDivElement>) => {
        event.currentTarget.setPointerCapture(event.pointerId);
        dedos.current.set(event.pointerId, {
            x: event.clientX,
            y: event.clientY,
        });
    };

    const arrastar = (event: PointerEvent<HTMLDivElement>) => {
        const anterior = dedos.current.get(event.pointerId);

        if (!anterior || lado === 0) {
            return;
        }

        const atual = { x: event.clientX, y: event.clientY };
        const outro = [...dedos.current.entries()].find(
            ([id]) => id !== event.pointerId,
        )?.[1];
        dedos.current.set(event.pointerId, atual);

        if (!outro) {
            setEnquadramento((e) =>
                moverEnquadramento(
                    tamanho,
                    e,
                    (atual.x - anterior.x) / lado,
                    (atual.y - anterior.y) / lado,
                ),
            );

            return;
        }

        // Pinça: aproxima pelo ponto entre os dedos e acompanha o movimento dele.
        const fator = distancia(atual, outro) / distancia(anterior, outro);
        const meioAntes = meio(anterior, outro);
        const meioDepois = meio(atual, outro);
        const foco = relativo(meioAntes);

        setEnquadramento((e) =>
            moverEnquadramento(
                tamanho,
                aproximarEnquadramento(
                    tamanho,
                    e,
                    e.zoom * (Number.isFinite(fator) ? fator : 1),
                    foco.x,
                    foco.y,
                ),
                (meioDepois.x - meioAntes.x) / lado,
                (meioDepois.y - meioAntes.y) / lado,
            ),
        );
    };

    const soltar = (event: PointerEvent<HTMLDivElement>) => {
        dedos.current.delete(event.pointerId);
    };

    const teclado = (event: KeyboardEvent<HTMLDivElement>) => {
        const passos: Record<string, [number, number]> = {
            ArrowLeft: [0.05, 0],
            ArrowRight: [-0.05, 0],
            ArrowUp: [0, 0.05],
            ArrowDown: [0, -0.05],
        };
        const passo = passos[event.key];

        if (passo) {
            event.preventDefault();
            setEnquadramento((e) =>
                moverEnquadramento(tamanho, e, passo[0], passo[1]),
            );
        }
    };

    return (
        <motion.div
            role="dialog"
            aria-modal="true"
            aria-labelledby={idTitulo}
            className="fixed inset-0 z-50 flex flex-col bg-background pt-safe pb-safe"
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
        >
            <h2
                id={idTitulo}
                className="px-5 pt-5 text-center font-display text-xl font-bold"
            >
                Ajustar foto
            </h2>

            <div className="flex flex-1 items-center justify-center px-4 py-4">
                <div
                    ref={quadro}
                    tabIndex={0}
                    aria-label="Foto: arraste para posicionar. Setas do teclado também movem."
                    className="relative aspect-square w-[min(100%,28rem,calc(100svh-19rem))] cursor-grab touch-none overflow-hidden rounded-2xl bg-surface outline-none select-none focus-visible:outline-2 focus-visible:outline-primary active:cursor-grabbing"
                    onPointerDown={tocar}
                    onPointerMove={arrastar}
                    onPointerUp={soltar}
                    onPointerCancel={soltar}
                    onKeyDown={teclado}
                >
                    <canvas ref={canvas} className="size-full" />
                    <div className="pointer-events-none absolute inset-0 rounded-full shadow-[0_0_0_9999px] ring-2 shadow-black/55 ring-white/70" />
                </div>
            </div>

            <div className="mx-auto w-full max-w-md space-y-4 px-5 pb-5">
                <p className="text-center text-sm text-muted">
                    Arraste para posicionar. Use dois dedos ou a barra para
                    aproximar.
                </p>

                <label className="flex min-h-11 items-center gap-3">
                    <ZoomOut className="size-5 shrink-0 text-muted" />
                    <span className="sr-only">Aproximar</span>
                    <input
                        type="range"
                        min={1}
                        max={maximo}
                        step={0.01}
                        value={enquadramento.zoom}
                        disabled={maximo <= 1}
                        onChange={(event) =>
                            setEnquadramento((e) =>
                                aproximarEnquadramento(
                                    tamanho,
                                    e,
                                    Number(event.target.value),
                                ),
                            )
                        }
                        className="h-11 w-full accent-primary"
                    />
                    <ZoomIn className="size-5 shrink-0 text-muted" />
                </label>

                <div className="grid grid-cols-2 gap-3">
                    <Botao
                        variante="secundario"
                        tamanho="lg"
                        onClick={onCancelar}
                    >
                        Cancelar
                    </Botao>
                    <Botao
                        tamanho="lg"
                        onClick={() =>
                            onConfirmar(
                                recorteDoEnquadramento(tamanho, enquadramento),
                            )
                        }
                    >
                        Usar foto
                    </Botao>
                </div>
            </div>
        </motion.div>
    );
}
