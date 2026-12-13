/**
 * localStorage com tolerância a falhas (aba anônima do Safari, armazenamento cheio).
 */
export function ler(chave: string): string | null {
    try {
        return localStorage.getItem(chave);
    } catch {
        return null;
    }
}

export function gravar(chave: string, valor: string | null): void {
    try {
        if (valor === null) {
            localStorage.removeItem(chave);
        } else {
            localStorage.setItem(chave, valor);
        }
    } catch {
        // Sem armazenamento: o app segue funcionando, só não lembra entre visitas.
    }
}

/** Identificador aleatório do aparelho, usado para contar visualizações sem login (nunca o IP). */
export function idDoDispositivo(): string {
    const salvo = ler('dispositivo');

    if (salvo) {
        return salvo;
    }

    const novo = crypto.randomUUID();
    gravar('dispositivo', novo);

    return novo;
}
