import { useEffect, useRef } from 'react';

/** Chama `callback` quando o elemento entra na tela (rolagem infinita). */
export function useAoAparecer<T extends Element>(
    callback: () => void,
    ativo: boolean,
) {
    const ref = useRef<T>(null);
    const ultimo = useRef(callback);
    ultimo.current = callback;

    useEffect(() => {
        const elemento = ref.current;

        if (!elemento || !ativo) {
            return;
        }

        const observador = new IntersectionObserver(
            (entradas) => {
                if (entradas.some((entrada) => entrada.isIntersecting)) {
                    ultimo.current();
                }
            },
            { rootMargin: '600px 0px' },
        );
        observador.observe(elemento);

        return () => observador.disconnect();
    }, [ativo]);

    return ref;
}
