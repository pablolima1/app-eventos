/** Quantos dias o card social fica escondido depois que a pessoa fecha. */
export const DIAS_ESCONDIDO = 7;

export type EstadoCardSocial = 'entrar' | 'convidar' | null;

/**
 * O que o card social da agenda mostra: sem login, o convite para entrar e ver os amigos; logado
 * sem seguir ninguém, o convite para chamar os amigos; com amigos, nada (os cards já mostram quem
 * vai). Fechado há menos de DIAS_ESCONDIDO dias, também nada.
 */
export function estadoDoCardSocial({
    logado,
    seguindo,
    fechadoEm,
    agora = new Date(),
}: {
    logado: boolean;
    /** Quantas pessoas a pessoa segue; undefined enquanto carrega. */
    seguindo: number | undefined;
    fechadoEm: string | null;
    agora?: Date;
}): EstadoCardSocial {
    const fechado = fechadoEm ? Date.parse(fechadoEm) : Number.NaN;

    if (
        !Number.isNaN(fechado) &&
        agora.getTime() - fechado < DIAS_ESCONDIDO * 86_400_000
    ) {
        return null;
    }

    if (!logado) {
        return 'entrar';
    }

    return seguindo === 0 ? 'convidar' : null;
}
