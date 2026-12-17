import { describe, expect, it } from 'vite-plus/test';
import { recorteQuadrado } from './foto';

describe('recorteQuadrado', () => {
    it('pega o centro de uma foto em pé e reduz para o lado máximo', () => {
        expect(recorteQuadrado(3024, 4032)).toEqual({
            x: 0,
            y: 504,
            lado: 3024,
            destino: 1024,
        });
    });

    it('pega o centro de uma foto deitada', () => {
        expect(recorteQuadrado(1600, 900)).toEqual({
            x: 350,
            y: 0,
            lado: 900,
            destino: 900,
        });
    });

    it('não aumenta foto pequena', () => {
        expect(recorteQuadrado(300, 300).destino).toBe(300);
    });
});
