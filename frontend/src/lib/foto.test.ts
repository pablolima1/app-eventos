import { describe, expect, it } from 'vite-plus/test';
import {
    ajustarEnquadramento,
    aproximarEnquadramento,
    enquadramentoInicial,
    moverEnquadramento,
    recorteDoEnquadramento,
    recorteQuadrado,
    zoomMaximo,
} from './foto';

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

describe('enquadramento', () => {
    const emPe = { largura: 3000, altura: 4000 };

    it('arrasta sem deixar faixa vazia fora da foto', () => {
        const inicial = enquadramentoInicial(emPe);

        // Arrastar para baixo mostra o topo; muito para baixo para no topo.
        expect(moverEnquadramento(emPe, inicial, 0, 0.1).centroY).toBe(1700);
        expect(moverEnquadramento(emPe, inicial, 0, 5).centroY).toBe(1500);
        // No zoom 1 o lado menor já ocupa o quadro: não anda para os lados.
        expect(moverEnquadramento(emPe, inicial, 0.3, 0).centroX).toBe(1500);
    });

    it('aproxima mantendo parado o ponto sob os dedos', () => {
        const perto = aproximarEnquadramento(
            emPe,
            enquadramentoInicial(emPe),
            2,
            0.25,
            -0.25,
        );

        // Lado visível vai de 3000 para 1500: o ponto a 1/4 do centro continua no mesmo lugar.
        expect(perto).toEqual({ zoom: 2, centroX: 1875, centroY: 1625 });
        expect(recorteDoEnquadramento(emPe, perto)).toEqual({
            x: 1125,
            y: 875,
            lado: 1500,
            destino: 1024,
        });
    });

    it('não afasta além da foto inteira nem aproxima além do limite', () => {
        const inicial = enquadramentoInicial(emPe);

        expect(aproximarEnquadramento(emPe, inicial, 0.5).zoom).toBe(1);
        expect(aproximarEnquadramento(emPe, inicial, 50).zoom).toBe(5);
        // Foto pequena aproxima menos, para não ficar borrada.
        expect(zoomMaximo({ largura: 320, altura: 480 })).toBe(2);
        expect(zoomMaximo({ largura: 100, altura: 100 })).toBe(1);
    });

    it('ao afastar, puxa o quadro de volta para dentro da foto', () => {
        const noCanto = ajustarEnquadramento(emPe, {
            zoom: 4,
            centroX: 3000,
            centroY: 4000,
        });

        expect(noCanto).toEqual({ zoom: 4, centroX: 2625, centroY: 3625 });
        expect(aproximarEnquadramento(emPe, noCanto, 1)).toEqual({
            zoom: 1,
            centroX: 1500,
            centroY: 2500,
        });
    });
});
