import { hora } from '@/lib/formatters';

type LocalAberto = App.Data.LocalAbertoData;
type Horario = App.Data.LocalHorarioData;

/** Ordem da semana no Brasil (segunda primeiro); o número segue a API: 0 = domingo. */
const DIAS: { valor: number; nome: string }[] = [
    { valor: 1, nome: 'Segunda' },
    { valor: 2, nome: 'Terça' },
    { valor: 3, nome: 'Quarta' },
    { valor: 4, nome: 'Quinta' },
    { valor: 5, nome: 'Sexta' },
    { valor: 6, nome: 'Sábado' },
    { valor: 0, nome: 'Domingo' },
];

/** "18:00" → "18h", "02:30" → "2h30". */
export function horaCurta(hhmm: string): string {
    const [horas, minutos] = hhmm.split(':');

    return minutos === '00'
        ? `${Number(horas)}h`
        : `${Number(horas)}h${minutos}`;
}

/**
 * Linha de situação do local: "Fecha em 40 min" na última hora, "Aberto até 2h" ou "Abre às 19h".
 * `fechaLogo` serve para pintar de outra cor.
 */
export function situacao(
    local: Pick<LocalAberto, 'aberto_agora' | 'abre_em' | 'fecha_em'>,
    agora: Date = new Date(),
): { texto: string; aberto: boolean; fechaLogo: boolean } {
    if (!local.aberto_agora) {
        return {
            texto: `Abre às ${hora(local.abre_em)}`,
            aberto: false,
            fechaLogo: false,
        };
    }

    const minutos = Math.round(
        (Date.parse(local.fecha_em) - agora.getTime()) / 60_000,
    );

    if (minutos <= 60) {
        return {
            texto: `Fecha em ${Math.max(minutos, 1)} min`,
            aberto: true,
            fechaLogo: true,
        };
    }

    return {
        texto: `Aberto até ${hora(local.fecha_em)}`,
        aberto: true,
        fechaLogo: false,
    };
}

/**
 * Horário da semana para a ficha do local, de segunda a domingo: "18h às 2h", "11h às 15h e 19h às 23h"
 * ou "Fechado". `hoje` marca o dia da semana da noite atual (0 = domingo).
 */
export function semana(
    horarios: Horario[],
    hoje: number,
): { nome: string; texto: string; hoje: boolean }[] {
    return DIAS.map((dia) => {
        const doDia = horarios
            .filter((horario) => horario.dia_semana === dia.valor)
            .sort((a, b) => a.abre.localeCompare(b.abre));

        return {
            nome: dia.nome,
            texto:
                doDia.length === 0
                    ? 'Fechado'
                    : doDia
                          .map((h) =>
                              h.abre === h.fecha
                                  ? '24 horas'
                                  : `${horaCurta(h.abre)} às ${horaCurta(h.fecha)}`,
                          )
                          .join(' e '),
            hoje: dia.valor === hoje,
        };
    });
}

/**
 * Dia da semana da "noite" atual em São Paulo: antes das 5h ainda conta o dia anterior (sábado
 * 1h da manhã = noite de sexta), como a API.
 */
export function diaDaNoite(agora: Date = new Date(), horaVirada = 5): number {
    const nome = new Intl.DateTimeFormat('en-US', {
        weekday: 'short',
        timeZone: 'America/Sao_Paulo',
    }).format(new Date(agora.getTime() - horaVirada * 60 * 60 * 1000));

    return ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].indexOf(nome);
}
