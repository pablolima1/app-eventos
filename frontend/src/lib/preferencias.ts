import { useCallback, useSyncExternalStore } from 'react';
import { gravar, ler } from '@/lib/armazenamento';

const CHAVE_CIDADE = 'preferencias.cidade';
const ouvintes = new Set<() => void>();

function assinar(ouvinte: () => void): () => void {
    ouvintes.add(ouvinte);

    return () => ouvintes.delete(ouvinte);
}

/**
 * Cidade escolhida na agenda (slug) ou "perto" para usar a localização do aparelho.
 * Fica salva no aparelho.
 */
export function useCidadeEscolhida(): [string | null, (valor: string) => void] {
    const valor = useSyncExternalStore(
        assinar,
        () => ler(CHAVE_CIDADE),
        () => null,
    );

    const definir = useCallback((novo: string) => {
        gravar(CHAVE_CIDADE, novo);
        ouvintes.forEach((ouvinte) => ouvinte());
    }, []);

    return [valor, definir];
}

const CHAVE_CARD_SOCIAL = 'preferencias.card-social-fechado-em';

/** Quando a pessoa fechou o card social da agenda (ISO), ou null. Fica salvo no aparelho. */
export function useCardSocialFechado(): [string | null, () => void] {
    const valor = useSyncExternalStore(
        assinar,
        () => ler(CHAVE_CARD_SOCIAL),
        () => null,
    );

    const fechar = useCallback(() => {
        gravar(CHAVE_CARD_SOCIAL, new Date().toISOString());
        ouvintes.forEach((ouvinte) => ouvinte());
    }, []);

    return [valor, fechar];
}
