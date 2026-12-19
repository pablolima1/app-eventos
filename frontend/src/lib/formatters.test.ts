import { describe, expect, it } from 'vite-plus/test';
import {
    acontecendoAgora,
    amigosVao,
    calendario,
    diaDaAgenda,
    diaRelativo,
    distancia,
    faixaTermometro,
    hora,
    mascaraCelular,
    preco,
    reaisParaCentavos,
} from '@/lib/formatters';

// Quarta-feira, 13/01/2027, 15h em Brasília.
const agora = new Date('2027-01-13T15:00:00-03:00');

describe('datas', () => {
    it('mostra a hora no horário de Brasília', () => {
        expect(hora('2027-01-15T21:00:00-03:00')).toBe('21h');
        expect(hora('2027-01-15T21:30:00-03:00')).toBe('21h30');
        expect(hora('2027-01-16T00:30:00Z')).toBe('21h30');
    });

    it('usa hoje, amanhã e o dia da semana na semana corrente', () => {
        expect(diaRelativo('2027-01-13T22:00:00-03:00', agora)).toBe('Hoje');
        expect(diaRelativo('2027-01-14T21:00:00-03:00', agora)).toBe('Amanhã');
        expect(diaRelativo('2027-01-16T21:00:00-03:00', agora)).toBe('Sábado');
        expect(diaRelativo('2027-01-23T21:00:00-03:00', agora)).toBe(
            'Sáb, 23 jan',
        );
    });

    it('não confunde o dia por causa do fuso UTC', () => {
        // 23h em Brasília já é o dia seguinte em UTC.
        expect(diaRelativo('2027-01-13T23:30:00-03:00', agora)).toBe('Hoje');
    });

    it('agrupa pelo dia da agenda, com a madrugada no dia anterior', () => {
        expect(diaDaAgenda('2027-01-16T00:30:00-03:00', agora)).toBe(
            'Sexta-feira',
        );
        expect(diaDaAgenda('2027-01-16T11:00:00-03:00', agora)).toBe('Sábado');
        expect(
            diaDaAgenda(
                '2027-01-14T01:00:00-03:00',
                new Date('2027-01-14T02:00:00-03:00'),
            ),
        ).toBe('Hoje');
    });

    it('monta o calendário do card', () => {
        expect(calendario('2027-01-16T21:00:00-03:00')).toEqual({
            semana: 'SÁB',
            dia: '16',
            mes: 'JAN',
        });
    });

    it('sabe se o evento está acontecendo, com 6 horas quando não há término', () => {
        expect(acontecendoAgora('2027-01-13T12:00:00-03:00', null, agora)).toBe(
            true,
        );
        expect(acontecendoAgora('2027-01-13T08:00:00-03:00', null, agora)).toBe(
            false,
        );
        expect(acontecendoAgora('2027-01-13T16:00:00-03:00', null, agora)).toBe(
            false,
        );
    });
});

describe('preço', () => {
    it.each([
        [
            { preco_tipo: 'gratuito', preco_min: null, preco_max: null },
            'Grátis',
        ],
        [{ preco_tipo: 'pago', preco_min: 2000, preco_max: null }, 'R$ 20'],
        [
            { preco_tipo: 'pago', preco_min: 2000, preco_max: 5000 },
            'R$ 20 a R$ 50',
        ],
        [{ preco_tipo: 'pago', preco_min: 1550, preco_max: 1550 }, 'R$ 15,50'],
        [{ preco_tipo: 'pago', preco_min: null, preco_max: null }, 'Pago'],
        [
            { preco_tipo: 'nao_informado', preco_min: null, preco_max: null },
            null,
        ],
    ] as const)('%o vira %s', (evento, esperado) => {
        expect(preco(evento)).toBe(esperado);
    });
});

it('formata a distância', () => {
    expect(distancia(null)).toBeNull();
    expect(distancia(10)).toBe('50 m');
    expect(distancia(349)).toBe('350 m');
    expect(distancia(1543)).toBe('1,5 km');
    expect(distancia(15722)).toBe('16 km');
});

it('separa o termômetro em três faixas', () => {
    expect(faixaTermometro(null)).toBeNull();
    expect(faixaTermometro(33)?.rotulo).toBe('Tranquilo');
    expect(faixaTermometro(34)?.rotulo).toBe('Movimentado');
    expect(faixaTermometro(67)?.rotulo).toBe('Vai lotar');
});

it('aplica a máscara de celular, aceitando o 55 colado', () => {
    expect(mascaraCelular('3')).toBe('(3');
    expect(mascaraCelular('319876')).toBe('(31) 9876');
    expect(mascaraCelular('31987654321')).toBe('(31) 98765-4321');
    expect(mascaraCelular('+55 31 98765-4321')).toBe('(31) 98765-4321');
});

describe('reaisParaCentavos', () => {
    it('converte o valor digitado em centavos', () => {
        expect(reaisParaCentavos('20')).toBe(2000);
        expect(reaisParaCentavos('20,5')).toBe(2050);
        expect(reaisParaCentavos('R$ 1.234,50')).toBe(123450);
    });

    it('recusa o que não é valor', () => {
        expect(reaisParaCentavos('')).toBeNull();
        expect(reaisParaCentavos('vinte')).toBeNull();
        expect(reaisParaCentavos('20,555')).toBeNull();
    });
});

describe('amigosVao', () => {
    it('cita os amigos pelo primeiro nome', () => {
        expect(amigosVao(['Ana Souza'], 1)).toBe('Ana vai');
        expect(amigosVao(['Ana Souza', 'Bia Lima'], 2)).toBe('Ana e Bia vão');
        expect(amigosVao(['Ana', 'Bia', 'Caio'], 3)).toBe(
            'Ana, Bia e mais 1 amigo vão',
        );
        expect(amigosVao(['Ana', 'Bia', 'Caio'], 7)).toBe(
            'Ana, Bia e mais 5 amigos vão',
        );
    });
});
