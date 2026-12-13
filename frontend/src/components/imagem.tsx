import { useState } from 'react';
import type { CSSProperties } from 'react';
import { cn } from '@/lib/utils';

type Props = {
    imagem: App.Data.ImagemData;
    alt: string;
    /** Largura em que a imagem aparece, para o navegador escolher a versão certa. Ex.: "100vw", "96px". */
    sizes: string;
    /** Primeira imagem da tela: carrega antes das outras. */
    prioridade?: boolean;
    ajuste?: 'cover' | 'contain';
    className?: string;
    style?: CSSProperties;
};

/**
 * Imagem com a cor predominante de fundo enquanto carrega e entrada suave.
 * O <img> ocupa o contêiner inteiro: defina tamanho ou proporção no pai.
 */
export function Imagem({
    imagem,
    alt,
    sizes,
    prioridade = false,
    ajuste = 'cover',
    className,
    style,
}: Props) {
    const [carregou, setCarregou] = useState(false);

    return (
        <div
            className={cn('relative overflow-hidden', className)}
            style={{ backgroundColor: imagem.cor, ...style }}
        >
            <img
                ref={(img) => {
                    // Imagem que já estava no cache não dispara onLoad depois da montagem.
                    if (img?.complete && img.naturalWidth > 0) {
                        setCarregou(true);
                    }
                }}
                src={imagem.url}
                srcSet={imagem.srcset}
                sizes={sizes}
                alt={alt}
                width={imagem.largura}
                height={imagem.altura}
                loading={prioridade ? 'eager' : 'lazy'}
                fetchPriority={prioridade ? 'high' : 'auto'}
                decoding="async"
                draggable={false}
                onLoad={() => setCarregou(true)}
                className={cn(
                    'absolute inset-0 size-full transition-[opacity,scale] duration-500 ease-mola',
                    ajuste === 'cover' ? 'object-cover' : 'object-contain',
                    carregou
                        ? 'scale-100 opacity-100'
                        : 'scale-[1.02] opacity-0',
                )}
            />
        </div>
    );
}

/** Matiz estável a partir de um texto, para cada evento sem capa ter "sua" cor. */
export function matizDe(texto: string): number {
    let hash = 0;

    for (const letra of texto) {
        hash = (hash * 31 + letra.charCodeAt(0)) | 0;
    }

    return Math.abs(hash) % 360;
}

/**
 * Capa para eventos sem imagem: gradiente com a cor do evento e o título em destaque.
 */
export function CapaGerada({
    semente,
    titulo,
    className,
    tamanhoTitulo = 'text-2xl',
}: {
    semente: string;
    titulo: string;
    className?: string;
    tamanhoTitulo?: string;
}) {
    const matiz = matizDe(semente);

    return (
        <div
            aria-hidden
            className={cn(
                'relative flex items-end overflow-hidden p-[8%]',
                className,
            )}
            style={{
                background: `radial-gradient(120% 90% at 85% 10%, hsl(${(matiz + 40) % 360} 85% 58%) 0%, transparent 55%),
                    radial-gradient(90% 80% at 10% 100%, hsl(${(matiz + 320) % 360} 80% 45%) 0%, transparent 60%),
                    hsl(${matiz} 55% 18%)`,
            }}
        >
            <span
                className={cn(
                    'font-display leading-[0.95] font-extrabold tracking-tight text-balance text-white/95 [text-shadow:0_2px_20px_rgb(0_0_0/0.25)]',
                    tamanhoTitulo,
                )}
            >
                {titulo}
            </span>
        </div>
    );
}

/** A capa do evento ou, sem ela, a capa gerada. */
export function CapaEvento({
    evento,
    sizes,
    prioridade,
    className,
    tamanhoTitulo,
}: {
    evento: App.Data.EventoResumoData;
    sizes: string;
    prioridade?: boolean;
    className?: string;
    tamanhoTitulo?: string;
}) {
    if (evento.capa) {
        return (
            <Imagem
                imagem={evento.capa}
                alt={
                    evento.capa_do_local
                        ? `Foto de ${evento.local.nome}`
                        : `Capa de ${evento.titulo}`
                }
                sizes={sizes}
                prioridade={prioridade}
                className={className}
            />
        );
    }

    return (
        <CapaGerada
            semente={evento.slug}
            titulo={evento.titulo}
            className={className}
            tamanhoTitulo={tamanhoTitulo}
        />
    );
}
