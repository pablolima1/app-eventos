/** Lado da foto enviada: o servidor reduz para 512, então isso só deixa folga para o recorte. */
export const LADO_ENVIO = 1024;

/** Menor pedaço da foto (em pixels da original) que dá para aproximar: mais que isso fica borrado. */
const LADO_MINIMO = 160;

/** Aproximação máxima, mesmo em foto grande. */
const ZOOM_MAXIMO = 5;

export type Recorte = {
    /** Canto do quadrado na imagem original. */
    x: number;
    y: number;
    /** Lado do quadrado na imagem original. */
    lado: number;
    /** Lado da imagem gerada (nunca maior que o recorte: não aumenta foto pequena). */
    destino: number;
};

/**
 * O que a pessoa escolheu no editor. `zoom` 1 = o lado menor da foto ocupa o quadro inteiro;
 * o centro está em pixels da foto original.
 */
export type Enquadramento = {
    zoom: number;
    centroX: number;
    centroY: number;
};

type Tamanho = { largura: number; altura: number };

function limitar(valor: number, minimo: number, maximo: number): number {
    return Math.min(Math.max(valor, minimo), maximo);
}

/** Lado do quadrado visível, em pixels da foto original. */
export function ladoVisivel(foto: Tamanho, zoom: number): number {
    return Math.min(foto.largura, foto.altura) / zoom;
}

export function zoomMaximo(foto: Tamanho): number {
    return limitar(
        Math.min(foto.largura, foto.altura) / LADO_MINIMO,
        1,
        ZOOM_MAXIMO,
    );
}

/** Começa mostrando o quadrado central, como o recorte automático fazia. */
export function enquadramentoInicial(foto: Tamanho): Enquadramento {
    return { zoom: 1, centroX: foto.largura / 2, centroY: foto.altura / 2 };
}

/** Mantém o zoom no intervalo e o quadro inteiro dentro da foto (sem faixa vazia). */
export function ajustarEnquadramento(
    foto: Tamanho,
    enquadramento: Enquadramento,
): Enquadramento {
    const zoom = limitar(enquadramento.zoom, 1, zoomMaximo(foto));
    const metade = ladoVisivel(foto, zoom) / 2;

    return {
        zoom,
        centroX: limitar(enquadramento.centroX, metade, foto.largura - metade),
        centroY: limitar(enquadramento.centroY, metade, foto.altura - metade),
    };
}

/**
 * Arrasta a foto. O deslocamento vem em frações do quadro (1 = a largura dele): arrastar para a
 * direita mostra o que está à esquerda.
 */
export function moverEnquadramento(
    foto: Tamanho,
    enquadramento: Enquadramento,
    dx: number,
    dy: number,
): Enquadramento {
    const lado = ladoVisivel(foto, enquadramento.zoom);

    return ajustarEnquadramento(foto, {
        ...enquadramento,
        centroX: enquadramento.centroX - dx * lado,
        centroY: enquadramento.centroY - dy * lado,
    });
}

/**
 * Aproxima ou afasta mantendo parado o ponto sob os dedos (ou o cursor). O foco vem em frações
 * do quadro a partir do centro (-0,5 a 0,5); sem foco, aproxima pelo centro.
 */
export function aproximarEnquadramento(
    foto: Tamanho,
    enquadramento: Enquadramento,
    zoom: number,
    focoX = 0,
    focoY = 0,
): Enquadramento {
    const novoZoom = limitar(zoom, 1, zoomMaximo(foto));
    const antes = ladoVisivel(foto, enquadramento.zoom);
    const depois = ladoVisivel(foto, novoZoom);

    return ajustarEnquadramento(foto, {
        zoom: novoZoom,
        centroX: enquadramento.centroX + focoX * (antes - depois),
        centroY: enquadramento.centroY + focoY * (antes - depois),
    });
}

/** O pedaço da foto que vai ser enviado, em pixels inteiros dentro da foto. */
export function recorteDoEnquadramento(
    foto: Tamanho,
    enquadramento: Enquadramento,
    maximo = LADO_ENVIO,
): Recorte {
    const { zoom, centroX, centroY } = ajustarEnquadramento(
        foto,
        enquadramento,
    );
    const lado = Math.max(
        1,
        Math.min(
            Math.round(ladoVisivel(foto, zoom)),
            foto.largura,
            foto.altura,
        ),
    );

    return {
        x: limitar(Math.round(centroX - lado / 2), 0, foto.largura - lado),
        y: limitar(Math.round(centroY - lado / 2), 0, foto.altura - lado),
        lado,
        destino: Math.min(lado, maximo),
    };
}

/** Quadrado central da foto, como o servidor recorta. */
export function recorteQuadrado(
    largura: number,
    altura: number,
    maximo = LADO_ENVIO,
): Recorte {
    const foto = { largura, altura };

    return recorteDoEnquadramento(foto, enquadramentoInicial(foto), maximo);
}

/**
 * Lê a foto escolhida já virada como a pessoa vê (EXIF) e convertida de HEIC, no iPhone. Devolve
 * `null` se o navegador não conseguir ler: aí o arquivo vai como está e o servidor decide.
 */
export async function lerFoto(arquivo: File): Promise<ImageBitmap | null> {
    try {
        return await createImageBitmap(arquivo, {
            imageOrientation: 'from-image',
        });
    } catch {
        return null;
    }
}

/**
 * Recorta e reduz a foto no aparelho antes de enviar: foto de celular tem vários MB, e o envio
 * pelo 4G fica lento.
 */
export async function recortarFoto(
    foto: ImageBitmap,
    recorte: Recorte,
): Promise<Blob | null> {
    const canvas = document.createElement('canvas');
    canvas.width = recorte.destino;
    canvas.height = recorte.destino;
    const contexto = canvas.getContext('2d');

    if (!contexto) {
        return null;
    }

    contexto.imageSmoothingQuality = 'high';
    contexto.drawImage(
        foto,
        recorte.x,
        recorte.y,
        recorte.lado,
        recorte.lado,
        0,
        0,
        recorte.destino,
        recorte.destino,
    );

    return new Promise<Blob | null>((resolver) =>
        canvas.toBlob(resolver, 'image/jpeg', 0.9),
    );
}
