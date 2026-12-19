import { describe, expect, it } from 'vitest';
import { estadoDoCardSocial } from '@/lib/card-social';

const agora = new Date('2027-01-15T20:00:00-03:00');

describe('estadoDoCardSocial', () => {
    it('convida para entrar sem login e para chamar amigos sem seguir ninguém', () => {
        expect(
            estadoDoCardSocial({
                logado: false,
                seguindo: undefined,
                fechadoEm: null,
                agora,
            }),
        ).toBe('entrar');
        expect(
            estadoDoCardSocial({
                logado: true,
                seguindo: 0,
                fechadoEm: null,
                agora,
            }),
        ).toBe('convidar');
    });

    it('some com amigos ou enquanto carrega quem a pessoa segue', () => {
        expect(
            estadoDoCardSocial({
                logado: true,
                seguindo: 3,
                fechadoEm: null,
                agora,
            }),
        ).toBeNull();
        expect(
            estadoDoCardSocial({
                logado: true,
                seguindo: undefined,
                fechadoEm: null,
                agora,
            }),
        ).toBeNull();
    });

    it('fica escondido por 7 dias depois de fechado', () => {
        const base = { logado: false, seguindo: undefined, agora };

        expect(
            estadoDoCardSocial({
                ...base,
                fechadoEm: '2027-01-10T20:00:00-03:00',
            }),
        ).toBeNull();
        expect(
            estadoDoCardSocial({
                ...base,
                fechadoEm: '2027-01-08T19:00:00-03:00',
            }),
        ).toBe('entrar');
    });
});
