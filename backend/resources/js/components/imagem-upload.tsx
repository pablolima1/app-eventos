import { ImagePlus, RefreshCw, Trash2 } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import type { DragEvent } from 'react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

type Props = {
    /** Imagem já salva (edição). */
    atual: App.Data.ImagemData | null;
    arquivo: File | null;
    removida: boolean;
    onArquivo: (arquivo: File | null) => void;
    onRemover: (removida: boolean) => void;
    error?: string;
    /** Texto de ajuda abaixo da área. */
    dica?: string;
    /** Largura mínima avisada na área vazia (null = sem mínimo). */
    larguraMinima?: number | null;
};

const ACEITOS = 'image/jpeg,image/png,image/webp';

/**
 * Escolha de imagem com prévia: clique ou arraste o arquivo. O servidor converte para WebP.
 */
export function ImagemUpload({
    atual,
    arquivo,
    removida,
    onArquivo,
    onRemover,
    error,
    dica,
    larguraMinima = 600,
}: Props) {
    const id = useId();
    const input = useRef<HTMLInputElement>(null);
    const [arrastando, setArrastando] = useState(false);
    const [previa, setPrevia] = useState<string | null>(null);

    useEffect(() => {
        if (!arquivo) {
            setPrevia(null);

            return;
        }

        const url = URL.createObjectURL(arquivo);
        setPrevia(url);

        return () => URL.revokeObjectURL(url);
    }, [arquivo]);

    const mostrada = previa ?? (removida ? null : (atual?.url ?? null));

    const escolher = (lista: FileList | null) => {
        const escolhido = lista?.[0];

        if (escolhido) {
            onArquivo(escolhido);
            onRemover(false);
        }
    };

    const soltar = (event: DragEvent<HTMLDivElement>) => {
        event.preventDefault();
        setArrastando(false);
        escolher(event.dataTransfer.files);
    };

    return (
        <div className="space-y-2">
            <div
                onDragOver={(event) => {
                    event.preventDefault();
                    setArrastando(true);
                }}
                onDragLeave={() => setArrastando(false)}
                onDrop={soltar}
                className={cn(
                    'relative flex min-h-48 items-center justify-center overflow-hidden rounded-lg border-2 border-dashed bg-muted/40 transition-colors',
                    arrastando && 'border-primary bg-primary/5',
                    error && 'border-destructive',
                )}
                style={
                    mostrada && !previa && atual
                        ? { backgroundColor: atual.cor }
                        : undefined
                }
            >
                {mostrada ? (
                    <img
                        src={mostrada}
                        alt="Prévia da imagem"
                        className="max-h-80 w-full object-contain"
                    />
                ) : (
                    <button
                        type="button"
                        onClick={() => input.current?.click()}
                        className="flex min-h-48 w-full flex-col items-center justify-center gap-2 p-6 text-center text-sm text-muted-foreground"
                    >
                        <ImagePlus className="size-8" />
                        <span>
                            <span className="font-medium text-foreground">
                                Escolha uma imagem
                            </span>{' '}
                            ou arraste para cá
                        </span>
                        <span className="text-xs">
                            JPG, PNG ou WebP
                            {larguraMinima !== null &&
                                `, com pelo menos ${larguraMinima} px de largura`}
                        </span>
                    </button>
                )}
            </div>

            <input
                ref={input}
                id={id}
                type="file"
                accept={ACEITOS}
                className="sr-only"
                onChange={(event) => {
                    escolher(event.target.files);
                    event.target.value = '';
                }}
            />

            {mostrada && (
                <div className="flex flex-wrap gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => input.current?.click()}
                    >
                        <RefreshCw />
                        Trocar imagem
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => {
                            onArquivo(null);
                            onRemover(atual !== null);
                        }}
                    >
                        <Trash2 />
                        Remover
                    </Button>
                </div>
            )}

            {dica && !error && (
                <p className="text-sm text-muted-foreground">{dica}</p>
            )}
            {error && <p className="text-sm text-destructive">{error}</p>}
        </div>
    );
}
