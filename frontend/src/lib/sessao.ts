import { useSyncExternalStore } from 'react';
import { gravar, ler } from '@/lib/armazenamento';

const CHAVE = 'sessao.token';
const ouvintes = new Set<() => void>();

export function tokenAtual(): string | null {
    return ler(CHAVE);
}

export function definirToken(token: string | null): void {
    gravar(CHAVE, token);
    ouvintes.forEach((ouvinte) => ouvinte());
}

function assinar(ouvinte: () => void): () => void {
    ouvintes.add(ouvinte);

    const outraAba = (event: StorageEvent) => {
        if (event.key === CHAVE) {
            ouvinte();
        }
    };
    window.addEventListener('storage', outraAba);

    return () => {
        ouvintes.delete(ouvinte);
        window.removeEventListener('storage', outraAba);
    };
}

/** Token da sessão; muda na hora em todas as telas (e abas) quando a pessoa entra ou sai. */
export function useToken(): string | null {
    return useSyncExternalStore(assinar, tokenAtual, () => null);
}
