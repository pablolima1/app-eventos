import { definirToken, tokenAtual } from '@/lib/sessao';

export const API_URL = (
    import.meta.env.VITE_API_URL ?? 'http://localhost:8092/api/v1'
).replace(/\/$/, '');

/** Erro da API com o status e, em 422, as mensagens por campo. */
export class ApiError extends Error {
    constructor(
        public readonly status: number,
        message: string,
        public readonly errors: Record<string, string[]> = {},
    ) {
        super(message);
        this.name = 'ApiError';
    }

    /** Primeira mensagem de um campo (ou a geral). */
    campo(nome: string): string | undefined {
        return this.errors[nome]?.[0];
    }
}

type Opcoes = {
    method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';
    body?: unknown;
    query?: Record<string, string | number | boolean | null | undefined>;
    signal?: AbortSignal;
};

function montarUrl(caminho: string, query: Opcoes['query']): string {
    const url = new URL(`${API_URL}${caminho}`);

    Object.entries(query ?? {}).forEach(([chave, valor]) => {
        if (
            valor !== null &&
            valor !== undefined &&
            valor !== '' &&
            valor !== false
        ) {
            url.searchParams.set(chave, valor === true ? '1' : String(valor));
        }
    });

    return url.toString();
}

function corpoDoErro(dados: unknown): {
    message: string;
    errors: Record<string, string[]>;
} {
    if (typeof dados !== 'object' || dados === null) {
        return { message: 'Algo deu errado. Tente de novo.', errors: {} };
    }

    const message =
        'message' in dados && typeof dados.message === 'string'
            ? dados.message
            : 'Algo deu errado. Tente de novo.';
    const errors: Record<string, string[]> = {};

    if (
        'errors' in dados &&
        typeof dados.errors === 'object' &&
        dados.errors !== null
    ) {
        Object.entries(dados.errors).forEach(([campo, mensagens]) => {
            if (Array.isArray(mensagens)) {
                errors[campo] = mensagens.filter(
                    (m): m is string => typeof m === 'string',
                );
            }
        });
    }

    return { message, errors };
}

export async function api<T>(caminho: string, opcoes: Opcoes = {}): Promise<T> {
    const token = tokenAtual();
    let resposta: Response;

    // FormData (envio de arquivo) vai como está: o navegador monta o multipart com o boundary.
    const multipart = opcoes.body instanceof FormData;

    try {
        resposta = await fetch(montarUrl(caminho, opcoes.query), {
            method: opcoes.method ?? 'GET',
            headers: {
                Accept: 'application/json',
                ...(opcoes.body !== undefined && !multipart
                    ? { 'Content-Type': 'application/json' }
                    : {}),
                ...(token ? { Authorization: `Bearer ${token}` } : {}),
            },
            body:
                opcoes.body instanceof FormData
                    ? opcoes.body
                    : opcoes.body !== undefined
                      ? JSON.stringify(opcoes.body)
                      : undefined,
            signal: opcoes.signal,
        });
    } catch (erro) {
        if (erro instanceof DOMException && erro.name === 'AbortError') {
            throw erro;
        }

        throw new ApiError(0, 'Sem conexão. Confira sua internet.');
    }

    if (resposta.status === 204) {
        return undefined as T;
    }

    const dados: unknown = await resposta.json().catch(() => null);

    if (!resposta.ok) {
        // Token expirado ou revogado: sai da conta para não ficar preso em erro.
        if (resposta.status === 401 && token) {
            definirToken(null);
        }

        const { message, errors } = corpoDoErro(dados);

        throw new ApiError(resposta.status, message, errors);
    }

    return dados as T;
}

/** Arquivo binário da API (ex.: a capa do evento para desenhar no canvas). */
export async function apiArquivo(caminho: string): Promise<Blob> {
    let resposta: Response;

    try {
        resposta = await fetch(montarUrl(caminho, {}));
    } catch {
        throw new ApiError(0, 'Sem conexão. Confira sua internet.');
    }

    if (!resposta.ok) {
        throw new ApiError(resposta.status, 'Arquivo não encontrado.');
    }

    return resposta.blob();
}
