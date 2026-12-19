import { describe, expect, it } from 'vite-plus/test';
import { diaDaNoite, horaCurta, semana, situacao } from './funcionamento';

// 15/01/2027 é uma sexta-feira. Horários em São Paulo (-03:00).
const sexta20h = new Date('2027-01-15T20:00:00-03:00');

describe('situacao', () => {
    it('mostra até quando fica aberto', () => {
        expect(
            situacao(
                {
                    aberto_agora: true,
                    abre_em: '2027-01-15T18:00:00-03:00',
                    fecha_em: '2027-01-16T02:00:00-03:00',
                },
                sexta20h,
            ),
        ).toEqual({ texto: 'Aberto até 2h', aberto: true, fechaLogo: false });
    });

    it('avisa na última hora', () => {
        expect(
            situacao(
                {
                    aberto_agora: true,
                    abre_em: '2027-01-15T11:00:00-03:00',
                    fecha_em: '2027-01-15T20:40:00-03:00',
                },
                sexta20h,
            ),
        ).toEqual({ texto: 'Fecha em 40 min', aberto: true, fechaLogo: true });
    });

    it('mostra quando abre', () => {
        expect(
            situacao(
                {
                    aberto_agora: false,
                    abre_em: '2027-01-15T22:30:00-03:00',
                    fecha_em: '2027-01-16T04:00:00-03:00',
                },
                sexta20h,
            ).texto,
        ).toBe('Abre às 22h30');
    });
});

describe('semana', () => {
    it('lista de segunda a domingo, com fechado, dois horários e 24 horas', () => {
        const dias = semana(
            [
                { dia_semana: 5, abre: '19:00', fecha: '23:00' },
                { dia_semana: 5, abre: '11:00', fecha: '15:00' },
                { dia_semana: 6, abre: '18:00', fecha: '02:30' },
                { dia_semana: 0, abre: '00:00', fecha: '00:00' },
            ],
            5,
        );

        expect(dias.map((d) => `${d.nome}: ${d.texto}`)).toEqual([
            'Segunda: Fechado',
            'Terça: Fechado',
            'Quarta: Fechado',
            'Quinta: Fechado',
            'Sexta: 11h às 15h e 19h às 23h',
            'Sábado: 18h às 2h30',
            'Domingo: 24 horas',
        ]);
        expect(dias.filter((d) => d.hoje).map((d) => d.nome)).toEqual([
            'Sexta',
        ]);
    });

    it('formata horas curtas', () => {
        expect(horaCurta('09:05')).toBe('9h05');
    });
});

describe('diaDaNoite', () => {
    it('de madrugada ainda é a noite anterior', () => {
        expect(diaDaNoite(sexta20h)).toBe(5);
        expect(diaDaNoite(new Date('2027-01-16T01:30:00-03:00'))).toBe(5);
        expect(diaDaNoite(new Date('2027-01-16T06:00:00-03:00'))).toBe(6);
    });
});
