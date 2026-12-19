/** Todas as datas são mostradas no horário de Brasília, seja qual for o fuso do aparelho. */
const FUSO = 'America/Sao_Paulo';

const partes = (data: Date, opcoes: Intl.DateTimeFormatOptions) =>
    Object.fromEntries(
        new Intl.DateTimeFormat('pt-BR', { timeZone: FUSO, ...opcoes })
            .formatToParts(data)
            .map((parte) => [parte.type, parte.value]),
    ) as Record<string, string>;

/** "2027-01-15" no fuso de Brasília. */
export function diaLocal(data: Date): string {
    const { year, month, day } = partes(data, {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    });

    return `${year}-${month}-${day}`;
}

function diasEntre(de: Date, ate: Date): number {
    const ms =
        Date.parse(`${diaLocal(ate)}T00:00:00Z`) -
        Date.parse(`${diaLocal(de)}T00:00:00Z`);

    return Math.round(ms / 86_400_000);
}

/** "21h" ou "21h30". */
export function hora(iso: string): string {
    const { hour, minute } = partes(new Date(iso), {
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
    });

    return minute === '00' ? `${Number(hour)}h` : `${Number(hour)}h${minute}`;
}

/** "Hoje", "Amanhã", "Sábado" (até 6 dias) ou "Sáb, 23 jan". */
export function diaRelativo(iso: string, agora: Date = new Date()): string {
    const data = new Date(iso);
    const diferenca = diasEntre(agora, data);

    if (diferenca === 0) {
        return 'Hoje';
    }

    if (diferenca === 1) {
        return 'Amanhã';
    }

    if (diferenca > 1 && diferenca < 7) {
        const { weekday } = partes(data, { weekday: 'long' });

        return capitalizar(weekday ?? '');
    }

    const { weekday, day, month } = partes(data, {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
    });

    return `${capitalizar((weekday ?? '').replace('.', ''))}, ${day} ${(month ?? '').replace('.', '')}`;
}

/**
 * Dia da agenda do evento, como a API agrupa: antes da virada (5h) ainda conta o dia anterior, então
 * quem abre à 0h30 de sábado aparece na sexta.
 */
export function diaDaAgenda(
    iso: string,
    agora: Date = new Date(),
    horaVirada = 5,
): string {
    const recuo = horaVirada * 3_600_000;

    return diaRelativo(
        new Date(Date.parse(iso) - recuo).toISOString(),
        new Date(agora.getTime() - recuo),
    );
}

/** "Hoje · 21h". */
export function quando(iso: string, agora: Date = new Date()): string {
    return `${diaRelativo(iso, agora)} · ${hora(iso)}`;
}

/** "Sáb, 16 jan · 21h": data fixa, para imagens que serão vistas em outro dia (Story). */
export function dataCompleta(iso: string): string {
    const { weekday, day, month } = partes(new Date(iso), {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
    });

    return `${capitalizar((weekday ?? '').replace('.', ''))}, ${day} ${(month ?? '').replace('.', '')} · ${hora(iso)}`;
}

/** Partes do "calendário" do card: { semana: 'SÁB', dia: '16', mes: 'JAN' }. */
export function calendario(iso: string): {
    semana: string;
    dia: string;
    mes: string;
} {
    const { weekday, day, month } = partes(new Date(iso), {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
    });
    const limpar = (texto: string | undefined) =>
        (texto ?? '').replace('.', '').toUpperCase();

    return { semana: limpar(weekday), dia: day ?? '', mes: limpar(month) };
}

/** Evento acontecendo agora (sem término cadastrado, conta 6 horas). */
export function acontecendoAgora(
    iniciaEm: string,
    terminaEm: string | null,
    agora: Date = new Date(),
): boolean {
    const inicio = Date.parse(iniciaEm);
    const fim = terminaEm ? Date.parse(terminaEm) : inicio + 6 * 3_600_000;

    return agora.getTime() >= inicio && agora.getTime() <= fim;
}

const reais = (centavos: number) =>
    `R$ ${(centavos / 100).toLocaleString('pt-BR', {
        minimumFractionDigits: centavos % 100 === 0 ? 0 : 2,
        maximumFractionDigits: 2,
    })}`;

/** "Grátis", "R$ 20", "R$ 20 a R$ 50" ou null quando o preço não foi informado. */
export function preco(evento: {
    preco_tipo: App.Enums.PrecoTipo;
    preco_min: number | null;
    preco_max: number | null;
}): string | null {
    if (evento.preco_tipo === 'gratuito') {
        return 'Grátis';
    }

    if (evento.preco_tipo !== 'pago' || evento.preco_min === null) {
        return evento.preco_tipo === 'pago' ? 'Pago' : null;
    }

    if (evento.preco_max === null || evento.preco_max === evento.preco_min) {
        return reais(evento.preco_min);
    }

    return `${reais(evento.preco_min)} a ${reais(evento.preco_max)}`;
}

/** "350 m", "1,5 km", "16 km". */
export function distancia(metros: number | null): string | null {
    if (metros === null) {
        return null;
    }

    if (metros < 1000) {
        return `${Math.max(50, Math.round(metros / 50) * 50)} m`;
    }

    const km = metros / 1000;

    return `${km < 10 ? km.toLocaleString('pt-BR', { maximumFractionDigits: 1 }) : Math.round(km)} km`;
}

export type FaixaTermometro = {
    rotulo: 'Tranquilo' | 'Movimentado' | 'Vai lotar';
    nivel: 1 | 2 | 3;
};

/** Faixas do termômetro (docs/MODELAGEM.md, seção 4). */
export function faixaTermometro(nota: number | null): FaixaTermometro | null {
    if (nota === null) {
        return null;
    }

    if (nota <= 33) {
        return { rotulo: 'Tranquilo', nivel: 1 };
    }

    return nota <= 66
        ? { rotulo: 'Movimentado', nivel: 2 }
        : { rotulo: 'Vai lotar', nivel: 3 };
}

/** Máscara de celular enquanto digita: "(31) 98765-4321". */
export function mascaraCelular(texto: string): string {
    const digitos = texto
        .replace(/\D/g, '')
        .replace(/^55(?=\d{11})/, '')
        .slice(0, 11);

    if (digitos.length <= 2) {
        return digitos.length ? `(${digitos}` : '';
    }

    if (digitos.length <= 7) {
        return `(${digitos.slice(0, 2)}) ${digitos.slice(2)}`;
    }

    return `(${digitos.slice(0, 2)}) ${digitos.slice(2, 7)}-${digitos.slice(7)}`;
}

/** "3 pessoas vão", "1 pessoa vai". */
export function pessoas(quantidade: number, verbo: 'vai' | 'talvez'): string {
    if (verbo === 'talvez') {
        return `${quantidade} talvez`;
    }

    return quantidade === 1 ? '1 pessoa vai' : `${quantidade} pessoas vão`;
}

/**
 * "Ana vai", "Ana e Bia vão" ou "Ana, Bia e mais 3 amigos vão", com o primeiro nome. `nomes` são os
 * primeiros amigos (a API manda até 3) e `total` conta todos.
 */
export function amigosVao(nomes: string[], total: number): string {
    const primeiros = nomes.map((nome) => nome.trim().split(/\s+/)[0] ?? nome);

    if (total <= 1) {
        return `${primeiros[0] ?? '1 amigo'} vai`;
    }

    if (total === 2 && primeiros.length >= 2) {
        return `${primeiros[0]} e ${primeiros[1]} vão`;
    }

    const citados = primeiros.slice(0, 2);
    const resto = total - citados.length;

    return `${citados.join(', ')} e mais ${resto} ${resto === 1 ? 'amigo' : 'amigos'} vão`;
}

function capitalizar(texto: string): string {
    return texto.charAt(0).toUpperCase() + texto.slice(1);
}

/** Valor digitado em reais ("20", "20,50", "1.234,50") em centavos. Null se não for um valor válido. */
export function reaisParaCentavos(texto: string): number | null {
    const limpo = texto.replace(/[R$\s]/g, '').replace(/\./g, '');

    if (!/^\d+(,\d{1,2})?$/.test(limpo)) {
        return null;
    }

    const [inteiro, decimal = ''] = limpo.split(',');

    return Number(inteiro) * 100 + Number(decimal.padEnd(2, '0'));
}
