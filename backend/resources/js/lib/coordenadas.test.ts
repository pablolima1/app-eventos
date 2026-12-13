import { describe, expect, it } from 'vite-plus/test';
import { formatCoordenadas, parseCoordenadas } from './coordenadas';

describe('parseCoordenadas', () => {
    it('lê o texto copiado do Google Maps', () => {
        expect(parseCoordenadas('-19.61813, -44.04312')).toEqual({
            latitude: -19.61813,
            longitude: -44.04312,
        });
    });

    it('aceita espaço ou ponto e vírgula como separador', () => {
        expect(parseCoordenadas(' -19.6 -44.0 ')).toEqual({
            latitude: -19.6,
            longitude: -44,
        });
        expect(parseCoordenadas('-19.6;-44.0')).toEqual({
            latitude: -19.6,
            longitude: -44,
        });
    });

    it('lê as coordenadas de um link do Google Maps', () => {
        expect(
            parseCoordenadas(
                'https://www.google.com/maps/place/Bar/@-19.6181,-44.0431,17z/data=x',
            ),
        ).toEqual({ latitude: -19.6181, longitude: -44.0431 });
    });

    it('rejeita texto sem coordenadas ou fora do intervalo', () => {
        expect(parseCoordenadas('Pedro Leopoldo')).toBeNull();
        expect(parseCoordenadas('')).toBeNull();
        expect(parseCoordenadas('-95.0, -44.0')).toBeNull();
        expect(parseCoordenadas('-19.0, -181.0')).toBeNull();
    });
});

describe('formatCoordenadas', () => {
    it('junta latitude e longitude ou devolve vazio', () => {
        expect(formatCoordenadas(-19.6181, -44.0431)).toBe(
            '-19.6181, -44.0431',
        );
        expect(formatCoordenadas(null, -44)).toBe('');
    });
});
