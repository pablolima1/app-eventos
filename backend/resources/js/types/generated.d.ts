declare namespace App {
namespace Data {
export type AtracaoData = {
id: number,
nome: string,
slug: string,
tipo: App.Enums.TipoAtracao,
instagram: string | null,
eventos_count: number | null,
};
export type AtracaoFiltrosData = {
busca: string | null,
tipo: App.Enums.TipoAtracao | null,
};
export type AtracaoFormData = {
nome: string,
tipo: App.Enums.TipoAtracao,
instagram: string | null,
};
export type EventoData = {
id: number,
titulo: string,
slug: string,
local_id: number,
local_nome: string,
cidade_nome: string,
inicia_em: string,
termina_em: string | null,
preco_tipo: App.Enums.PrecoTipo,
preco_min: number | null,
preco_max: number | null,
status: App.Enums.StatusEvento,
em_destaque: boolean,
total_vou: number,
total_talvez: number,
termometro: number | null,
};
export type EventoFiltrosData = {
busca: string | null,
cidade_id: number | null,
status: App.Enums.StatusEvento | null,
periodo: App.Enums.EventoPeriodo,
};
export type EventoFormData = {
local_id: number,
titulo: string,
descricao: string | null,
inicia_em: string,
termina_em: string | null,
preco_tipo: App.Enums.PrecoTipo,
preco_min: number | null,
preco_max: number | null,
link_ingresso: string | null,
status: App.Enums.StatusEvento,
fonte: App.Enums.FonteEvento,
fonte_url: string | null,
categoria_ids: number[],
atracao_ids: number[],
};
export type LocalData = {
id: number,
cidade_id: number,
cidade_nome: string,
nome: string,
slug: string,
descricao: string | null,
cep: string | null,
logradouro: string | null,
numero: string | null,
bairro: string | null,
latitude: number,
longitude: number,
instagram: string | null,
telefone: string | null,
parceiro: boolean,
verificado: boolean,
eventos_count: number | null,
};
export type LocalFiltrosData = {
busca: string | null,
cidade_id: number | null,
ordenar: App.Enums.LocalOrdenacao,
direcao: App.Enums.SortDirection,
};
export type LocalFormData = {
cidade_id: number,
nome: string,
descricao: string | null,
cep: string | null,
logradouro: string | null,
numero: string | null,
bairro: string | null,
latitude: number,
longitude: number,
instagram: string | null,
telefone: string | null,
parceiro: boolean,
verificado: boolean,
};
export type UserData = {
id: number,
name: string,
email: string | null,
avatar: string | null,
email_verified_at: string | null,
created_at: string,
};
}
namespace Enums {
export type EventoPeriodo = 'proximos' | 'passados' | 'todos';
export type FonteEvento = 'manual' | 'instagram' | 'parceiro';
export type Genero = 'mulher' | 'homem' | 'nao_binario' | 'prefiro_nao_dizer';
export type LocalOrdenacao = 'nome' | 'created_at';
export type MotivoDenuncia = 'assedio' | 'perfil_falso' | 'menor_de_idade' | 'conteudo_improprio' | 'spam' | 'outro';
export type PapelUsuario = 'usuario' | 'moderador' | 'admin';
export type PrecoTipo = 'gratuito' | 'pago' | 'nao_informado';
export type ProvedorSocial = 'google' | 'apple';
export type SortDirection = 'asc' | 'desc';
export type StatusDenuncia = 'aberta' | 'em_analise' | 'resolvida' | 'descartada';
export type StatusEvento = 'rascunho' | 'publicado' | 'cancelado';
export type StatusPresenca = 'vou' | 'talvez';
export type StatusUsuario = 'ativo' | 'suspenso' | 'banido';
export type TipoAcaoModeracao = 'advertencia' | 'suspensao' | 'banimento' | 'remocao_conteudo' | 'reativacao';
export type TipoAtracao = 'banda' | 'dj' | 'artista' | 'outro';
export type TipoDocumentoLegal = 'termos_uso' | 'privacidade';
export type Uf = 'AC' | 'AL' | 'AP' | 'AM' | 'BA' | 'CE' | 'DF' | 'ES' | 'GO' | 'MA' | 'MT' | 'MS' | 'MG' | 'PA' | 'PB' | 'PR' | 'PE' | 'PI' | 'RJ' | 'RN' | 'RS' | 'RO' | 'RR' | 'SC' | 'SP' | 'SE' | 'TO';
export type Visibilidade = 'anonima' | 'todos' | 'quem_sigo' | 'mutuos';
}
}
declare namespace Illuminate {
export type CursorPaginator<TKey, TValue> = {
data: TKey extends string ? Record<TKey, TValue> : TValue[],
links: {
url: string | null,
label: string,
active: boolean,
}[],
meta: {
path: string,
per_page: number,
next_cursor: string | null,
next_page_url: string | null,
prev_cursor: string | null,
prev_page_url: string | null,
},
};
export type CursorPaginatorInterface<TKey, TValue> = Illuminate.CursorPaginator<TKey, TValue>;
export type LengthAwarePaginator<TKey, TValue> = {
data: TKey extends string ? Record<TKey, TValue> : TValue[],
links: {
url: string | null,
label: string,
active: boolean,
}[],
meta: {
total: number,
current_page: number,
first_page_url: string,
from: number | null,
last_page: number,
last_page_url: string,
next_page_url: string | null,
path: string,
per_page: number,
prev_page_url: string | null,
to: number | null,
},
};
export type LengthAwarePaginatorInterface<TKey, TValue> = Illuminate.LengthAwarePaginator<TKey, TValue>;
}
declare namespace Spatie {
namespace LaravelData {
export type CursorPaginatedDataCollection<TKey, TValue> = Illuminate.CursorPaginator<TKey, TValue>;
export type PaginatedDataCollection<TKey, TValue> = Illuminate.LengthAwarePaginator<TKey, TValue>;
}
}
