/** Lado da foto enviada: o servidor reduz para 512, então isso só deixa folga para o recorte. */
export const LADO_ENVIO = 1024;

export type Recorte = {
    /** Canto do quadrado na imagem original. */
    x: number;
    y: number;
    /** Lado do quadrado na imagem original. */
    lado: number;
    /** Lado da imagem gerada (nunca maior que o recorte: não aumenta foto pequena). */
    destino: number;
};

/** Quadrado central da foto, como o servidor recorta. */
export function recorteQuadrado(
    largura: number,
    altura: number,
    maximo = LADO_ENVIO,
): Recorte {
    const lado = Math.min(largura, altura);

    return {
        x: Math.floor((largura - lado) / 2),
        y: Math.floor((altura - lado) / 2),
        lado,
        destino: Math.min(lado, maximo),
    };
}

/**
 * Recorta e reduz a foto no aparelho antes de enviar: foto de celular tem vários MB, e o envio
 * pelo 4G fica lento. Também converte HEIC do iPhone em JPEG. Se o navegador não conseguir ler a
 * foto, envia o arquivo original e o servidor decide.
 */
export async function prepararFoto(arquivo: File): Promise<Blob> {
    try {
        const bitmap = await createImageBitmap(arquivo, {
            imageOrientation: 'from-image',
        });
        const recorte = recorteQuadrado(bitmap.width, bitmap.height);
        const canvas = document.createElement('canvas');
        canvas.width = recorte.destino;
        canvas.height = recorte.destino;
        const contexto = canvas.getContext('2d');

        if (!contexto) {
            bitmap.close();

            return arquivo;
        }

        contexto.imageSmoothingQuality = 'high';
        contexto.drawImage(
            bitmap,
            recorte.x,
            recorte.y,
            recorte.lado,
            recorte.lado,
            0,
            0,
            recorte.destino,
            recorte.destino,
        );
        bitmap.close();

        const blob = await new Promise<Blob | null>((resolver) =>
            canvas.toBlob(resolver, 'image/jpeg', 0.9),
        );

        return blob ?? arquivo;
    } catch {
        return arquivo;
    }
}
