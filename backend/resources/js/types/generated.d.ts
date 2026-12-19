declare namespace App {
namespace Data {
export type AcaoModeracaoData = {
acao: App.Enums.TipoAcaoModeracao,
acao_label: string,
motivo: string,
moderador_nome: string | null,
criada_em: string,
};
export type AgendaFiltrosData = {
periodo: App.Enums.PeriodoAgenda,
cidade: string | null,
latitude: number | null,
longitude: number | null,
raio_km: number | null,
categoria: string | null,
gratuito: boolean,
com_atracao: boolean,
};
export type AlvoModeracaoData = {
tipo: App.Enums.TipoAlvoDenuncia,
nome: string,
avatar_url: string | null,
instagram: string | null,
bio: string | null,
status_usuario: App.Enums.StatusUsuario | null,
status_usuario_label: string | null,
suspenso_ate: string | null,
desde: string | null,
status_evento: App.Enums.StatusEvento | null,
local: string | null,
inicia_em: string | null,
evento_id: number | null,
equipe: boolean,
local_id: number | null,
horario_do_local: boolean,
};
export type AmigoData = {
public_id: string,
nome: string,
avatar_url: string | null,
};
export type AmigosQueVaoData = {
total: number,
pessoas: App.Data.AmigoData[],
};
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
export type AtracaoResumoData = {
slug: string,
nome: string,
tipo: App.Enums.TipoAtracao,
instagram: string | null,
};
export type CategoriaData = {
slug: string,
nome: string,
};
export type CidadeData = {
slug: string,
nome: string,
uf: App.Enums.Uf,
latitude: number,
longitude: number,
raio_km: number,
};
export type CidadeFormData = {
nome: string,
uf: App.Enums.Uf,
latitude: number,
longitude: number,
raio_km: number,
ativa: boolean,
};
export type CidadePainelData = {
id: number,
nome: string,
slug: string,
uf: App.Enums.Uf,
latitude: number,
longitude: number,
raio_km: number,
ativa: boolean,
locais_count: number | null,
eventos_futuros_count: number | null,
};
export type ConviteData = {
public_id: string,
primeiro_nome: string,
avatar_url: string | null,
};
export type DashboardCidadeData = {
id: number,
nome: string,
eventos_semana: number,
eventos_mes: number,
};
export type DashboardData = {
eventos_proxima_semana: number,
confirmacoes_semana: number,
confirmacoes_variacao: number | null,
novas_contas_semana: number,
novas_contas_variacao: number | null,
denuncias_pendentes: number,
confirmacoes_por_dia: {
dia: string,
total: number,
}[],
eventos_em_alta: App.Data.DashboardEventoData[],
cidades: App.Data.DashboardCidadeData[],
};
export type DashboardEventoData = {
id: number,
titulo: string,
local: string,
cidade: string,
inicia_em: string,
total_vou: number,
total_talvez: number,
termometro: number | null,
};
export type DenunciaFiltrosData = {
situacao: App.Enums.SituacaoDenuncia,
tipo: App.Enums.TipoAlvoDenuncia | null,
};
export type DenunciaFormData = {
tipo: App.Enums.TipoAlvoDenuncia,
alvo: string,
motivo: App.Enums.MotivoDenuncia,
descricao: string | null,
};
export type DenunciaResumoData = {
id: number,
tipo: App.Enums.TipoAlvoDenuncia | null,
alvo_nome: string,
motivo: App.Enums.MotivoDenuncia,
motivo_label: string,
descricao: string | null,
status: App.Enums.StatusDenuncia,
status_label: string,
denunciante_nome: string | null,
criada_em: string,
denuncias_pendentes_do_alvo: number,
};
export type DocumentoLegalData = {
tipo: App.Enums.TipoDocumentoLegal,
titulo: string,
versao: string,
publicado_em: string | null,
html: string | null,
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
export type EventoDetalheData = {
evento: App.Data.EventoResumoData,
descricao: string | null,
link_ingresso: string | null,
atracoes: App.Data.AtracaoResumoData[],
total_visualizacoes: number,
perfil_publico: App.Data.PerfilPublicoData,
minha_presenca: App.Data.MinhaPresencaData | null,
horarios: App.Data.LocalHorarioData[],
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
export type EventoResumoData = {
slug: string,
tipo: App.Enums.TipoEvento,
titulo: string,
inicia_em: string,
termina_em: string | null,
status: App.Enums.StatusEvento,
preco_tipo: App.Enums.PrecoTipo,
preco_min: number | null,
preco_max: number | null,
capa: App.Data.ImagemData | null,
capa_do_local: boolean,
em_destaque: boolean,
local: App.Data.LocalResumoData,
categorias: App.Data.CategoriaData[],
total_vou: number,
total_talvez: number,
termometro: number | null,
distancia_m: number | null,
amigos: App.Data.AmigosQueVaoData | null,
};
export type GrupoPerfilData = {
chave: string,
label: string,
percentual: number,
};
export type ImagemData = {
url: string,
srcset: string,
largura: number,
altura: number,
cor: string,
};
export type LocalAbertoData = {
evento: App.Data.EventoResumoData,
aberto_agora: boolean,
abre_em: string,
fecha_em: string,
distancia_m: number | null,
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
horarios: App.Data.LocalHorarioData[],
excecoes: App.Data.LocalExcecaoData[],
};
export type LocalExcecaoData = {
data: string,
fechado: boolean,
abre: string | null,
fecha: string | null,
motivo: string | null,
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
horarios: App.Data.LocalHorarioData[],
excecoes: App.Data.LocalExcecaoData[],
};
export type LocalHorarioData = {
dia_semana: number,
abre: string,
fecha: string,
};
export type LocalResumoData = {
slug: string,
nome: string,
bairro: string | null,
logradouro: string | null,
numero: string | null,
cidade: string,
cidade_slug: string,
latitude: number,
longitude: number,
instagram: string | null,
verificado: boolean,
capa: App.Data.ImagemData | null,
};
export type MinhaPresencaData = {
status: App.Enums.StatusPresenca,
visibilidade: App.Enums.Visibilidade,
};
export type ModeracaoFormData = {
acao: App.Enums.TipoAcaoModeracao | null,
motivo: string,
dias: number | null,
};
export type PerfilData = {
public_id: string,
nome: string,
email: string | null,
telefone: string | null,
data_nascimento: string | null,
genero: App.Enums.Genero | null,
instagram: string | null,
bio: string | null,
avatar_url: string | null,
cidade: string | null,
visibilidade_padrao: App.Enums.Visibilidade,
perfil_completo: boolean,
termos_pendentes: boolean,
};
export type PerfilFormData = {
nome?: string,
data_nascimento?: string,
genero?: App.Enums.Genero,
instagram?: string | null,
bio?: string | null,
cidade?: string | null,
visibilidade_padrao?: App.Enums.Visibilidade,
};
export type PerfilPublicoData = {
disponivel: boolean,
total: number,
minimo: number,
generos: App.Data.GrupoPerfilData[],
faixas: App.Data.GrupoPerfilData[],
};
export type PessoaData = {
public_id: string,
nome: string,
avatar_url: string | null,
instagram: string | null,
bio: string | null,
voce_segue: boolean,
segue_voce: boolean,
};
export type PessoaPresenteData = {
public_id: string,
nome: string,
instagram: string | null,
avatar_url: string | null,
status: App.Enums.StatusPresenca,
voce_segue: boolean,
};
export type PresencaFormData = {
status: App.Enums.StatusPresenca,
visibilidade: App.Enums.Visibilidade | null,
};
export type SessaoData = {
token: string,
novo_usuario: boolean,
usuario: App.Data.PerfilData,
};
export type SugestaoEventoData = {
id: number,
cidade: string,
local_nome: string,
titulo: string,
descricao: string | null,
inicia_em: string,
termina_em: string | null,
preco_tipo: App.Enums.PrecoTipo,
preco_min: number | null,
link: string | null,
relacao: App.Enums.RelacaoSugestao,
relacao_label: string,
contato_nome: string,
contato_telefone: string,
status: App.Enums.StatusSugestao,
status_label: string,
evento_id: number | null,
motivo_recusa: string | null,
analisada_por: string | null,
analisada_em: string | null,
enviada_em: string,
};
export type SugestaoEventoFormData = {
cidade: string,
local_nome: string,
titulo: string,
descricao: string | null,
inicia_em: string,
termina_em: string | null,
preco_tipo: App.Enums.PrecoTipo,
preco_min: number | null,
link: string | null,
relacao: App.Enums.RelacaoSugestao,
contato_nome: string,
contato_telefone: string,
};
export type SugestaoFiltrosData = {
status: App.Enums.StatusSugestao,
};
export type UserData = {
id: number,
name: string,
email: string | null,
avatar: string | null,
email_verified_at: string | null,
created_at: string,
};
export type UsuarioFiltrosData = {
busca: string | null,
status: App.Enums.StatusUsuario | null,
papel: App.Enums.PapelUsuario | null,
ordenar: App.Enums.UsuarioOrdenacao,
direcao: App.Enums.SortDirection,
};
export type UsuarioResumoData = {
id: number,
public_id: string,
nome: string | null,
email: string | null,
instagram: string | null,
avatar_url: string | null,
cidade_nome: string | null,
papel: App.Enums.PapelUsuario,
papel_label: string,
status: App.Enums.StatusUsuario,
status_label: string,
suspenso_ate: string | null,
entrou_com: string[],
presencas_count: number,
criado_em: string,
};
}
namespace Enums {
export type EventoPeriodo = 'proximos' | 'passados' | 'todos';
export type FonteEvento = 'manual' | 'instagram' | 'parceiro';
export type Genero = 'mulher' | 'homem' | 'nao_binario' | 'prefiro_nao_dizer';
export type LocalOrdenacao = 'nome' | 'created_at';
export type MotivoDenuncia = 'assedio' | 'perfil_falso' | 'menor_de_idade' | 'conteudo_improprio' | 'spam' | 'local_fechado' | 'outro';
export type PapelUsuario = 'usuario' | 'moderador' | 'admin';
export type PeriodoAgenda = 'hoje' | 'fim_de_semana' | 'proximos';
export type PrecoTipo = 'gratuito' | 'pago' | 'nao_informado';
export type ProvedorSocial = 'google' | 'apple';
export type RelacaoSugestao = 'local' | 'produtor' | 'publico';
export type SituacaoDenuncia = 'pendentes' | 'resolvidas' | 'descartadas' | 'todas';
export type SortDirection = 'asc' | 'desc';
export type StatusDenuncia = 'aberta' | 'em_analise' | 'resolvida' | 'descartada';
export type StatusEvento = 'rascunho' | 'publicado' | 'cancelado';
export type StatusPresenca = 'vou' | 'talvez';
export type StatusSugestao = 'pendente' | 'aprovada' | 'recusada';
export type StatusUsuario = 'ativo' | 'suspenso' | 'banido';
export type TipoAcaoModeracao = 'advertencia' | 'suspensao' | 'banimento' | 'remocao_conteudo' | 'reativacao';
export type TipoAlvoDenuncia = 'user' | 'evento';
export type TipoAtracao = 'banda' | 'dj' | 'artista' | 'outro';
export type TipoDocumentoLegal = 'termos_uso' | 'privacidade';
export type TipoEvento = 'especial' | 'funcionamento';
export type Uf = 'AC' | 'AL' | 'AP' | 'AM' | 'BA' | 'CE' | 'DF' | 'ES' | 'GO' | 'MA' | 'MT' | 'MS' | 'MG' | 'PA' | 'PB' | 'PR' | 'PE' | 'PI' | 'RJ' | 'RN' | 'RS' | 'RO' | 'RR' | 'SC' | 'SP' | 'SE' | 'TO';
export type UsuarioOrdenacao = 'name' | 'created_at';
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
