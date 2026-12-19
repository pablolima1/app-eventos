import {
    keepPreviousData,
    useInfiniteQuery,
    useMutation,
    useQuery,
    useQueryClient,
} from '@tanstack/react-query';
import { api, apiArquivo } from '@/lib/api';
import { idDoDispositivo } from '@/lib/armazenamento';
import { definirToken, tokenAtual, useToken } from '@/lib/sessao';
import type {
    FiltrosAgenda,
    Paginado,
    RegiaoAgenda,
    RespostaPresenca,
} from '@/lib/tipos';

export const chaves = {
    cidades: ['cidades'] as const,
    categorias: ['categorias'] as const,
    // Com o token na chave: logado, a agenda traz os amigos que vão; ao entrar ou sair, busca de novo.
    agenda: (filtros: FiltrosAgenda, token: string | null) =>
        ['agenda', filtros, token] as const,
    locaisAbertos: (regiao: RegiaoAgenda, token: string | null) =>
        ['locais-abertos', regiao, token] as const,
    evento: (slug: string) => ['evento', slug] as const,
    quemVai: (slug: string) => ['quem-vai', slug] as const,
    minhaAgenda: ['minha-agenda'] as const,
    perfil: ['perfil'] as const,
    legal: ['legal'] as const,
    pessoa: (publicId: string) => ['pessoa', publicId] as const,
    seguindo: ['seguindo'] as const,
    seguidores: ['seguidores'] as const,
    convite: (publicId: string) => ['convite', publicId] as const,
    bloqueados: ['bloqueados'] as const,
    documentoLegal: (tipo: App.Enums.TipoDocumentoLegal) =>
        ['legal', tipo] as const,
};

const HORA = 60 * 60 * 1000;

export function useCidades() {
    return useQuery({
        queryKey: chaves.cidades,
        queryFn: ({ signal }) =>
            api<App.Data.CidadeData[]>('/cidades', { signal }),
        staleTime: HORA,
    });
}

export function useCategorias() {
    return useQuery({
        queryKey: chaves.categorias,
        queryFn: ({ signal }) =>
            api<App.Data.CategoriaData[]>('/categorias', { signal }),
        staleTime: HORA,
    });
}

export function useAgenda(filtros: FiltrosAgenda, habilitada = true) {
    const token = useToken();

    return useInfiniteQuery({
        queryKey: chaves.agenda(filtros, token),
        queryFn: ({ pageParam, signal }) =>
            api<Paginado<App.Data.EventoResumoData>>('/eventos', {
                signal,
                query: { ...filtros, page: pageParam },
            }),
        initialPageParam: 1,
        getNextPageParam: (ultima) =>
            ultima.meta.current_page < ultima.meta.last_page
                ? ultima.meta.current_page + 1
                : undefined,
        placeholderData: keepPreviousData,
        enabled: habilitada,
        staleTime: 60 * 1000,
    });
}

/**
 * Bares e restaurantes abertos agora ou que abrem mais tarde hoje, pelo horário semanal. Atualiza
 * sozinho a cada 5 minutos, porque "aberto" muda com o relógio.
 */
export function useLocaisAbertos(regiao: RegiaoAgenda, habilitada = true) {
    const token = useToken();

    return useQuery({
        queryKey: chaves.locaisAbertos(regiao, token),
        queryFn: ({ signal }) =>
            api<App.Data.LocalAbertoData[]>('/locais/abertos', {
                signal,
                query: regiao,
            }),
        placeholderData: keepPreviousData,
        enabled: habilitada,
        staleTime: 60 * 1000,
        refetchInterval: 5 * 60 * 1000,
    });
}

export function useEvento(slug: string) {
    return useQuery({
        queryKey: chaves.evento(slug),
        queryFn: ({ signal }) =>
            api<App.Data.EventoDetalheData>(`/eventos/${slug}`, { signal }),
        staleTime: 30 * 1000,
    });
}

export function useQuemVai(slug: string, habilitada: boolean) {
    return useQuery({
        queryKey: chaves.quemVai(slug),
        queryFn: ({ signal }) =>
            api<Paginado<App.Data.PessoaPresenteData>>(
                `/eventos/${slug}/quem-vai`,
                { signal },
            ),
        enabled: habilitada,
    });
}

export function useMinhaAgenda() {
    const token = useToken();

    return useQuery({
        queryKey: chaves.minhaAgenda,
        queryFn: ({ signal }) =>
            api<Paginado<App.Data.EventoResumoData>>('/eu/agenda', { signal }),
        enabled: token !== null,
    });
}

export function usePerfil() {
    const token = useToken();

    return useQuery({
        queryKey: [...chaves.perfil, token],
        queryFn: ({ signal }) => api<App.Data.PerfilData>('/eu', { signal }),
        enabled: token !== null,
        staleTime: 5 * 60 * 1000,
    });
}

/** Capa do evento (ou foto do local) com CORS, para desenhar no Story. */
export function capaParaStory(slug: string): Promise<Blob> {
    return apiArquivo(`/eventos/${slug}/capa`);
}

/** Registra a visualização uma vez por abertura da página (o servidor conta uma por dia). */
export function registrarVisualizacao(slug: string): void {
    void api(`/eventos/${slug}/visualizacoes`, {
        method: 'POST',
        body: { dispositivo: idDoDispositivo() },
    }).catch(() => undefined);
}

/** Versão em vigor dos termos e da política (sem o texto). */
export function useDocumentosLegais() {
    return useQuery({
        queryKey: chaves.legal,
        queryFn: ({ signal }) =>
            api<App.Data.DocumentoLegalData[]>('/legal', { signal }),
        staleTime: HORA,
    });
}

export function useDocumentoLegal(tipo: App.Enums.TipoDocumentoLegal) {
    return useQuery({
        queryKey: chaves.documentoLegal(tipo),
        queryFn: ({ signal }) =>
            api<App.Data.DocumentoLegalData>(`/legal/${tipo}`, { signal }),
        staleTime: HORA,
    });
}

/** Versões lidas, no formato que a API espera ({ termos_uso: "1.0", ... }). */
export function versoesDos(
    documentos: App.Data.DocumentoLegalData[],
): Partial<Record<App.Enums.TipoDocumentoLegal, string>> {
    return Object.fromEntries(
        documentos.map((documento) => [documento.tipo, documento.versao]),
    );
}

export function useAceitarTermos() {
    const cliente = useQueryClient();

    return useMutation({
        mutationFn: (versoes: Partial<Record<string, string>>) =>
            api<App.Data.PerfilData>('/eu/termos', {
                method: 'POST',
                body: { versoes },
            }),
        onSuccess: (perfil) =>
            cliente.setQueryData([...chaves.perfil, tokenAtual()], perfil),
        onError: () =>
            void cliente.invalidateQueries({ queryKey: chaves.legal }),
    });
}

/** Baixa o arquivo meus-dados.json com tudo o que o app guarda sobre a pessoa. */
export async function baixarMeusDados(): Promise<void> {
    const dados = await api<unknown>('/eu/dados');
    const arquivo = new Blob([JSON.stringify(dados, null, 2)], {
        type: 'application/json',
    });
    const url = URL.createObjectURL(arquivo);
    const link = document.createElement('a');
    link.href = url;
    link.download = 'meus-dados.json';
    link.click();
    window.setTimeout(() => URL.revokeObjectURL(url), 1000);
}

export function useExcluirConta() {
    const cliente = useQueryClient();

    return useMutation({
        mutationFn: () => api<undefined>('/eu', { method: 'DELETE' }),
        onSuccess: () => {
            definirToken(null);
            cliente.clear();
        },
    });
}

export function usePessoa(publicId: string | null) {
    return useQuery({
        queryKey: chaves.pessoa(publicId ?? ''),
        queryFn: ({ signal }) =>
            api<App.Data.PessoaData>(`/pessoas/${publicId}`, { signal }),
        enabled: publicId !== null,
    });
}

export function useSeguindo(habilitada = true) {
    return useQuery({
        queryKey: chaves.seguindo,
        queryFn: ({ signal }) =>
            api<Paginado<App.Data.PessoaData>>('/eu/seguindo', { signal }),
        enabled: habilitada,
    });
}

export function useSeguidores() {
    return useQuery({
        queryKey: chaves.seguidores,
        queryFn: ({ signal }) =>
            api<Paginado<App.Data.PessoaData>>('/eu/seguidores', { signal }),
    });
}

/** Quem mandou o link de convite (aberto, sem login). */
export function useConvite(publicId: string) {
    return useQuery({
        queryKey: chaves.convite(publicId),
        queryFn: ({ signal }) =>
            api<App.Data.ConviteData>(`/convites/${publicId}`, { signal }),
        retry: false,
    });
}

export function useBloqueados() {
    return useQuery({
        queryKey: chaves.bloqueados,
        queryFn: ({ signal }) =>
            api<Paginado<App.Data.PessoaData>>('/eu/bloqueados', { signal }),
    });
}

/** Seguir muda quem vê as presenças: atualiza o perfil da pessoa, as listas e o "quem vai". */
export function useSeguir(publicId: string) {
    const cliente = useQueryClient();
    const chave = chaves.pessoa(publicId);

    return useMutation({
        mutationFn: (seguir: boolean) =>
            api(`/pessoas/${publicId}/seguir`, {
                method: seguir ? 'PUT' : 'DELETE',
            }),
        onMutate: async (seguir) => {
            await cliente.cancelQueries({ queryKey: chave });
            const anterior = cliente.getQueryData<App.Data.PessoaData>(chave);

            if (anterior) {
                cliente.setQueryData(chave, {
                    ...anterior,
                    voce_segue: seguir,
                });
            }

            return { anterior };
        },
        onError: (_erro, _seguir, contexto) => {
            if (contexto?.anterior) {
                cliente.setQueryData(chave, contexto.anterior);
            }
        },
        onSettled: () => {
            void cliente.invalidateQueries({ queryKey: chave });
            void cliente.invalidateQueries({ queryKey: chaves.seguindo });
            void cliente.invalidateQueries({ queryKey: chaves.seguidores });
            void cliente.invalidateQueries({ queryKey: ['quem-vai'] });
            void cliente.invalidateQueries({ queryKey: ['agenda'] });
            void cliente.invalidateQueries({ queryKey: ['locais-abertos'] });
        },
    });
}

export function useBloquear() {
    const cliente = useQueryClient();

    return useMutation({
        mutationFn: ({
            publicId,
            bloquear,
        }: {
            publicId: string;
            bloquear: boolean;
        }) =>
            api(`/pessoas/${publicId}/bloqueio`, {
                method: bloquear ? 'PUT' : 'DELETE',
            }),
        onSettled: (_resposta, _erro, { publicId }) => {
            cliente.removeQueries({ queryKey: chaves.pessoa(publicId) });
            void cliente.invalidateQueries({ queryKey: chaves.bloqueados });
            void cliente.invalidateQueries({ queryKey: chaves.seguindo });
            void cliente.invalidateQueries({ queryKey: chaves.seguidores });
            void cliente.invalidateQueries({ queryKey: ['quem-vai'] });
            void cliente.invalidateQueries({ queryKey: ['agenda'] });
            void cliente.invalidateQueries({ queryKey: ['locais-abertos'] });
        },
    });
}

export type AlvoDenuncia = {
    tipo: App.Enums.TipoAlvoDenuncia;
    /** public_id da pessoa ou slug do evento. */
    alvo: string;
};

export function useDenunciar() {
    return useMutation({
        mutationFn: (
            dados: AlvoDenuncia & {
                motivo: App.Enums.MotivoDenuncia;
                descricao: string | null;
            },
        ) =>
            api<{ mensagem: string }>('/denuncias', {
                method: 'POST',
                body: dados,
            }),
    });
}

export function useEnviarSugestao() {
    return useMutation({
        mutationFn: (
            dados: App.Data.SugestaoEventoFormData & { site: string },
        ) =>
            api<{ mensagem: string }>('/sugestoes-evento', {
                method: 'POST',
                body: dados,
            }),
    });
}

export function usePedirCodigo() {
    return useMutation({
        mutationFn: (telefone: string) =>
            api<{ mensagem: string; validade_minutos: number }>(
                '/auth/telefone/codigo',
                {
                    method: 'POST',
                    body: { telefone },
                },
            ),
    });
}

export function useEntrarComTelefone() {
    const cliente = useQueryClient();

    return useMutation({
        mutationFn: (dados: { telefone: string; codigo: string }) =>
            api<App.Data.SessaoData>('/auth/telefone/entrar', {
                method: 'POST',
                body: { ...dados, dispositivo: nomeDoAparelho() },
            }),
        onSuccess: (sessao) => {
            definirToken(sessao.token);
            cliente.setQueryData(
                [...chaves.perfil, sessao.token],
                sessao.usuario,
            );
            void cliente.invalidateQueries({ queryKey: ['evento'] });
        },
    });
}

export function usePedirCodigoPorEmail() {
    return useMutation({
        mutationFn: (email: string) =>
            api<{ mensagem: string; validade_minutos: number }>(
                '/auth/email/codigo',
                {
                    method: 'POST',
                    body: { email },
                },
            ),
    });
}

export function useEntrarComEmail() {
    const cliente = useQueryClient();

    return useMutation({
        mutationFn: (dados: { email: string; codigo: string }) =>
            api<App.Data.SessaoData>('/auth/email/entrar', {
                method: 'POST',
                body: { ...dados, dispositivo: nomeDoAparelho() },
            }),
        onSuccess: (sessao) => {
            definirToken(sessao.token);
            cliente.setQueryData(
                [...chaves.perfil, sessao.token],
                sessao.usuario,
            );
            void cliente.invalidateQueries({ queryKey: ['evento'] });
        },
    });
}

export function useEntrarComGoogle() {
    const cliente = useQueryClient();

    return useMutation({
        mutationFn: (idToken: string) =>
            api<App.Data.SessaoData>('/auth/google', {
                method: 'POST',
                body: { id_token: idToken, dispositivo: nomeDoAparelho() },
            }),
        onSuccess: (sessao) => {
            definirToken(sessao.token);
            cliente.setQueryData(
                [...chaves.perfil, sessao.token],
                sessao.usuario,
            );
            void cliente.invalidateQueries({ queryKey: ['evento'] });
        },
    });
}

export function useAtualizarPerfil() {
    const cliente = useQueryClient();
    const token = useToken();

    return useMutation({
        mutationFn: (dados: Partial<Record<string, string | null>>) =>
            api<App.Data.PerfilData>('/eu', { method: 'PATCH', body: dados }),
        onSuccess: (perfil) =>
            cliente.setQueryData([...chaves.perfil, token], perfil),
    });
}

/** Envia a foto já recortada no aparelho (ver `recortarFoto`). */
export function useTrocarFoto() {
    const cliente = useQueryClient();
    const token = useToken();

    return useMutation({
        mutationFn: (foto: Blob) => {
            const dados = new FormData();
            dados.append('foto', foto, 'foto.jpg');

            return api<App.Data.PerfilData>('/eu/foto', {
                method: 'POST',
                body: dados,
            });
        },
        onSuccess: (perfil) =>
            cliente.setQueryData([...chaves.perfil, token], perfil),
    });
}

export function useRemoverFoto() {
    const cliente = useQueryClient();
    const token = useToken();

    return useMutation({
        mutationFn: () =>
            api<App.Data.PerfilData>('/eu/foto', { method: 'DELETE' }),
        onSuccess: (perfil) =>
            cliente.setQueryData([...chaves.perfil, token], perfil),
    });
}

export function useSair() {
    const cliente = useQueryClient();

    return useMutation({
        mutationFn: () =>
            api('/auth/sair', { method: 'POST' }).catch(() => undefined),
        onSettled: () => {
            definirToken(null);
            cliente.removeQueries({ queryKey: chaves.perfil });
            cliente.removeQueries({ queryKey: chaves.minhaAgenda });
            cliente.removeQueries({ queryKey: chaves.seguindo });
            cliente.removeQueries({ queryKey: chaves.seguidores });
            void cliente.invalidateQueries({ queryKey: ['evento'] });
        },
    });
}

/**
 * Confirma, altera ou desfaz a presença. A tela muda na hora (otimista) e volta se o servidor recusar.
 */
export function usePresenca(slug: string) {
    const cliente = useQueryClient();
    const chave = chaves.evento(slug);

    return useMutation({
        mutationFn: (
            dados: {
                status: App.Enums.StatusPresenca;
                visibilidade?: App.Enums.Visibilidade;
            } | null,
        ) =>
            dados === null
                ? api<undefined>(`/eventos/${slug}/presenca`, {
                      method: 'DELETE',
                  })
                : api<RespostaPresenca>(`/eventos/${slug}/presenca`, {
                      method: 'PUT',
                      body: dados,
                  }),
        onMutate: async (dados) => {
            await cliente.cancelQueries({ queryKey: chave });
            const anterior =
                cliente.getQueryData<App.Data.EventoDetalheData>(chave);

            if (anterior) {
                cliente.setQueryData<App.Data.EventoDetalheData>(chave, {
                    ...anterior,
                    evento: {
                        ...anterior.evento,
                        ...totaisOtimistas(anterior, dados),
                    },
                    minha_presenca:
                        dados === null
                            ? null
                            : {
                                  status: dados.status,
                                  visibilidade:
                                      dados.visibilidade ??
                                      anterior.minha_presenca?.visibilidade ??
                                      'anonima',
                              },
                });
            }

            return { anterior };
        },
        onError: (_erro, _dados, contexto) => {
            if (contexto?.anterior) {
                cliente.setQueryData(chave, contexto.anterior);
            }
        },
        onSuccess: (resposta) => {
            if (resposta) {
                cliente.setQueryData<App.Data.EventoDetalheData>(
                    chave,
                    (atual) =>
                        atual
                            ? {
                                  ...atual,
                                  minha_presenca: resposta.presenca,
                                  evento: {
                                      ...atual.evento,
                                      total_vou: resposta.total_vou,
                                      total_talvez: resposta.total_talvez,
                                  },
                              }
                            : atual,
                );
            }
        },
        onSettled: () => {
            void cliente.invalidateQueries({ queryKey: chaves.minhaAgenda });
            void cliente.invalidateQueries({ queryKey: chave });
            void cliente.invalidateQueries({ queryKey: ['agenda'] });
        },
    });
}

function totaisOtimistas(
    atual: App.Data.EventoDetalheData,
    novo: { status: App.Enums.StatusPresenca } | null,
): { total_vou: number; total_talvez: number } {
    let { total_vou: vou, total_talvez: talvez } = atual.evento;
    const antes = atual.minha_presenca?.status;

    if (antes === 'vou') vou -= 1;
    if (antes === 'talvez') talvez -= 1;
    if (novo?.status === 'vou') vou += 1;
    if (novo?.status === 'talvez') talvez += 1;

    return { total_vou: Math.max(0, vou), total_talvez: Math.max(0, talvez) };
}

function nomeDoAparelho(): string {
    const agente = navigator.userAgent;

    if (/iPhone/.test(agente)) return 'iPhone';
    if (/Android/.test(agente)) return 'Android';

    return 'Navegador';
}
