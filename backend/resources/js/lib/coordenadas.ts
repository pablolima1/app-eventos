export type Coordenadas = { latitude: number; longitude: number };

const NUMERO = String.raw`-?\d{1,3}(?:\.\d+)?`;

/**
 * Lê coordenadas coladas do Google Maps: "-19.6181, -44.0431" (clique com o botão direito no mapa)
 * ou um link com "@-19.6181,-44.0431,17z". Retorna `null` se não reconhecer ou estiver fora do intervalo.
 */
export function parseCoordenadas(texto: string): Coordenadas | null {
    const doLink = texto.match(new RegExp(`@(${NUMERO}),(${NUMERO})`));
    const simples = texto
        .trim()
        .match(new RegExp(`^(${NUMERO})\\s*[,;\\s]\\s*(${NUMERO})$`));
    const match = doLink ?? simples;

    if (!match) {
        return null;
    }

    const latitude = Number(match[1]);
    const longitude = Number(match[2]);

    if (Math.abs(latitude) > 90 || Math.abs(longitude) > 180) {
        return null;
    }

    return { latitude, longitude };
}

export function formatCoordenadas(
    latitude: number | null | undefined,
    longitude: number | null | undefined,
): string {
    return latitude == null || longitude == null
        ? ''
        : `${latitude}, ${longitude}`;
}

/** Link para conferir o ponto no Google Maps. */
export function googleMapsUrl({ latitude, longitude }: Coordenadas): string {
    return `https://www.google.com/maps/search/?api=1&query=${latitude},${longitude}`;
}
