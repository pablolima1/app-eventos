# Modelagem do Banco

> Última atualização: 12/12/2026 · Status: **implementada** (migrations em `backend/database/migrations`)
> Banco: **MySQL 8.4 (LTS)** · Referência: [`PLANO.md`](PLANO.md)

## 1. Convenções

Seguem as convenções do boilerplate (`~/projetos/boilerplate`):

- **Nomes de negócio em português** (tabelas, colunas e valores de enum): `eventos`, `locais`, `cidade_id`, `status = 'publicado'`.
- **Estruturas do Laravel continuam em inglês**: `users`, `user_id`, `created_at`, `personal_access_tokens`, `jobs`.
- Plurais irregulares pedem `protected $table` no Model: `Local` → `locais` e `Atracao` → `atracoes`. Pivôs também recebem nome explícito.
- Enums como `string` no banco, com um Enum PHP no código (igual ao `ClienteStatus` do boilerplate). Isso evita migrations para incluir valores novos.
- **IDs internos** `bigint`. A API **nunca expõe o `id` de usuário**: usa `users.public_id` (ULID), para ninguém enumerar perfis. Eventos, locais, cidades e atrações aparecem na API pelo `slug`.
- Datas de negócio (`inicia_em`, `termina_em`, `destaque_ate`) em `datetime`, no fuso `America/Sao_Paulo` (padrão do boilerplate). A API envia ISO 8601 com o fuso.
- Dinheiro em **centavos** (inteiro), como no boilerplate.
- Localização em `POINT SRID 4326 NOT NULL` com `SPATIAL INDEX`. O "perto de mim" filtra primeiro por uma caixa ao redor do ponto (`MBRContains`, que usa o índice) e depois calcula a distância real em metros (`ST_Distance_Sphere`). Atenção: no SRID 4326 o MySQL lê `POINT(latitude longitude)`, nessa ordem.
- Os testes também rodam em MySQL (banco `app_eventos_testing`), porque o SQLite não tem índice nem funções espaciais.
- Soft delete (`deleted_at`) só onde existe valor em recuperar: eventos, locais, atrações e usuários.

## 2. Diagrama

```mermaid
erDiagram
    cidades ||--o{ locais : tem
    cidades ||--o{ eventos : tem
    cidades ||--o{ users : "cidade do usuário"
    locais ||--o{ eventos : sedia
    eventos }o--o{ atracoes : evento_atracao
    eventos }o--o{ categorias : evento_categoria
    eventos ||--o{ presencas : recebe
    users ||--o{ presencas : confirma
    presencas ||--o{ curtidas_presenca : recebe
    users ||--o{ curtidas_presenca : curte
    users ||--o{ seguidores : segue
    users ||--o{ locais_seguidos : segue
    locais ||--o{ locais_seguidos : "é seguido"
    users ||--o{ bloqueios : bloqueia
    users ||--o{ denuncias : faz
    denuncias ||--o{ acoes_moderacao : gera
    users ||--o{ contas_sociais : "entra com"
    eventos ||--o{ visualizacoes_evento : recebe
    cidades ||--o{ sugestoes_evento : recebe
    sugestoes_evento |o--o| eventos : "vira"
    documentos_legais ||--o{ consentimentos : aceito_em
    users ||--o{ consentimentos : aceita
```

## 3. Tabelas

### 3.1 Geografia e catálogo

**`cidades`**: base da expansão (regra 1 do plano).
| Coluna | Tipo | Observação |
|---|---|---|
| id | bigint | |
| nome | string | "Pedro Leopoldo" |
| slug | string, único | `pedro-leopoldo` |
| uf | char(2) | |
| localizacao | point | Centro da cidade. Define a cidade padrão pela localização do usuário. |
| raio_km | smallint | Área atendida (padrão 25). Cobre cidades vizinhas como Lagoa Santa, Matozinhos e Confins. |
| ativa | boolean | Só cidades ativas aparecem no app. |
| timestamps | | |

**`locais`**: bares, casas de show, praças, clubes.
| Coluna | Tipo | Observação |
|---|---|---|
| id, cidade_id | bigint | Índice em `cidade_id`. |
| nome, slug | string | `slug` único por cidade. |
| descricao | text, null | |
| cep, logradouro, numero, bairro | string, null | Endereço como no boilerplate. |
| localizacao | point | Obrigatória: é ela que faz o mapa e o "perto de mim" funcionarem. Índice espacial. |
| instagram, telefone | string, null | Instagram sem o `@`. Telefone só com dígitos. |
| capa_path | string, null | Caminho no S3/R2 (regra 4). |
| parceiro | boolean | Parceiro de lançamento (seção 6 do plano). |
| verificado | boolean | Selo de local verificado, previsto no plano pago. |
| timestamps, deleted_at | | |

**`eventos`**
| Coluna | Tipo | Observação |
|---|---|---|
| id | bigint | |
| cidade_id | bigint | Repete a cidade do local para filtrar sem join. |
| local_id | bigint | Obrigatório. Evento em praça ou rua → cadastra a praça como local (cadastro rápido no painel). |
| titulo, slug | string | `slug` único. Usado no link compartilhável. |
| descricao | text, null | |
| inicia_em | datetime | Índice composto `(cidade_id, status, inicia_em)`: é a consulta de "Hoje" e "Próximos". |
| termina_em | datetime, null | Sem valor = considera `inicia_em` + 6h. |
| preco_tipo | string | `gratuito`, `pago`, `nao_informado`. Alimenta o filtro "Gratuito". |
| preco_min, preco_max | int, null | Em centavos. |
| link_ingresso | string, null | |
| capa_path | string, null | |
| status | string | `rascunho`, `publicado`, `cancelado`. |
| destaque_ate | datetime, null | Destaque (depois, pago). Nulo = sem destaque. |
| fonte, fonte_url | string, null | `manual`, `instagram`, `parceiro`. De onde veio a agenda (seção 6). |
| criado_por | bigint, null | `users.id` do admin que cadastrou. |
| total_vou, total_talvez, total_visualizacoes | int | **Contadores** atualizados em fila. Evitam `COUNT(*)` em toda listagem. |
| termometro | smallint, null | Nota de 0 a 100, recalculada em fila (ver seção 4). |
| publicado_em | datetime, null | |
| timestamps, deleted_at | | |

**`atracoes`**: bandas, DJs, artistas. São globais, não pertencem a uma cidade, porque o mesmo artista toca em vários lugares.
| Coluna | Tipo | Observação |
|---|---|---|
| id, nome, slug | | `slug` único. |
| tipo | string | `banda`, `dj`, `artista`, `outro`. |
| instagram, foto_path | string, null | |
| timestamps, deleted_at | | |

**`evento_atracao`** (pivô): `evento_id`, `atracao_id`, `horario` (datetime, null), `ordem` (smallint). Chave primária `(evento_id, atracao_id)`.

**`categorias`**: estilo musical e tipo de evento (sertanejo, pagode, eletrônica, rock, festa junina...). Colunas `id`, `nome`, `slug`.
**`evento_categoria`** (pivô): `evento_id`, `categoria_id`, com chave única.

**`sugestoes_evento`**: eventos enviados pelo "Divulgue seu evento" do app (aberto, sem login), à espera da equipe.
Aprovar abre o cadastro de evento já preenchido; ao salvar, a sugestão vira `aprovada` e guarda o `evento_id`.
| Coluna | Tipo | Observação |
|---|---|---|
| cidade_id | bigint | Só cidades ativas. |
| local_nome | string | Como a pessoa escreveu. O painel marca o local cadastrado com o mesmo nome, se houver. |
| titulo, descricao, inicia_em, termina_em | | Como em `eventos`. |
| preco_tipo, preco_min | | Centavos. |
| link | string, null | Post do Instagram ou ingresso. Vira o `fonte_url` do evento. |
| relacao | string | `local`, `produtor`, `publico`. Locais e produtores são candidatos a parceiros. |
| contato_nome, contato_telefone | string | WhatsApp sem máscara. Só a equipe vê. |
| enviada_por | bigint, null | Conta logada no app, se havia. |
| status | string | `pendente`, `aprovada`, `recusada`. |
| evento_id, motivo_recusa, analisada_por, analisada_em | null | Resultado da análise. |
| timestamps | | |

### 3.2 Usuários e autenticação

**`users`**: tabela do Laravel, com as colunas novas em português.
| Coluna | Tipo | Observação |
|---|---|---|
| id | bigint | Uso interno. |
| public_id | ulid, único | Identificador exposto na API. |
| name | string | Já existe no boilerplate. |
| email | string, null, único | Nulo para quem entrou só por telefone. |
| telefone | string, null, único | Só dígitos (DDD + número, sem o 55). Também ajuda contra contas falsas. |
| telefone_verificado_em | timestamp, null | |
| data_nascimento | date, null | **Nunca sai pela API.** Serve para exigir 18+ e calcular a faixa etária. Fica nulo até a pessoa completar o cadastro, e é obrigatório para confirmar presença. |
| genero | string, null | `mulher`, `homem`, `nao_binario`, `prefiro_nao_dizer`. Obrigatório para confirmar presença. |
| instagram | string, null | Botão "ver Instagram" no perfil. |
| bio | string(160), null | |
| avatar_path | string, null | |
| cidade_id | bigint, null | Cidade padrão do feed. |
| visibilidade_padrao | string | Padrão `anonima`. Pré-seleciona a opção ao confirmar presença. |
| papel | string | `usuario`, `moderador`, `admin`. Define o acesso ao painel. |
| status | string | `ativo`, `suspenso`, `banido`. |
| suspenso_ate | timestamp, null | |
| timestamps, deleted_at | | |

**`contas_sociais`**: login com Google e Apple (o Apple entra quando houver app nativo). Colunas `user_id`, `provedor` (`google`, `apple`), `provedor_id`, `email`. Chave única `(provedor, provedor_id)`. Fica separado de `users` porque a mesma pessoa pode vincular mais de um provedor.

O login por telefone usa código por SMS ou WhatsApp. Os códigos ficam no **cache/Redis com expiração**, não no banco.

### 3.3 Presença e social

**`presencas`**: o coração do app.
| Coluna | Tipo | Observação |
|---|---|---|
| id, evento_id, user_id | bigint | Chave única `(evento_id, user_id)`: uma presença por pessoa por evento. |
| status | string | `vou`, `talvez`. Depois entra `estou_aqui` (check-in). |
| visibilidade | string | `anonima` (padrão), `todos`, `quem_sigo`, `mutuos`. |
| genero | string | **Cópia** do gênero no momento da confirmação. |
| idade | tinyint | **Idade no momento da confirmação.** Uso interno: a API só devolve faixas. |
| timestamps | | Índice `(evento_id, status)`. |

Por que copiar gênero e idade para a presença:
- O perfil do público vira um `GROUP BY` numa só tabela, sem join com `users`.
- A estatística de um evento passado não muda quando a pessoa faz aniversário.
- As **faixas etárias são configuráveis** (`config/`, ex.: `[18, 25, 35, 45]` → 18–24, 25–34, 35–44, 45+). Como a idade fica guardada, mudar as faixas não exige recalcular nada.
- A idade exata **nunca sai pela API**: só o percentual por faixa.

Uma presença anônima entra nos totais e no perfil do público, mas **nunca aparece em listas** e não pode ser curtida.

**`curtidas_presenca`**: `presenca_id`, `user_id`, `created_at`. Chave única. A curtida só é aceita em presença não anônima que o usuário tem permissão de ver.

**`seguidores`**: `seguidor_id` → `seguido_id` (ambos `users`), `created_at`. Chave única e índice reverso. Sem aprovação no MVP: a privacidade é controlada pela visibilidade da presença.

**`locais_seguidos`**: `user_id`, `local_id`, `created_at`. Base da futura "notificação para seguidores do local".

**`bloqueios`**: `bloqueador_id`, `bloqueado_id`, `created_at`. O bloqueio vale **nos dois sentidos**: nenhum dos dois vê a presença, o perfil ou as curtidas do outro.

#### Quem pode ver uma presença aberta
Um visitante V vê a presença da pessoa P quando **não existe bloqueio entre V e P** e:
- `todos`: qualquer usuário logado;
- `quem_sigo`: P segue V;
- `mutuos`: P segue V **e** V segue P.

Quem não está logado vê só os totais e o perfil agregado, nunca pessoas. Essa regra fica em um único lugar (um scope ou Repository de visibilidade), coberta por testes.

### 3.4 Moderação e LGPD

**`denuncias`**
| Coluna | Tipo | Observação |
|---|---|---|
| id, denunciante_id | bigint | |
| denunciavel_type, denunciavel_id | morph | Pode ser um usuário, uma presença, um evento ou um local. |
| motivo | string | `assedio`, `perfil_falso`, `menor_de_idade`, `conteudo_improprio`, `spam`, `outro`. |
| descricao | text, null | |
| status | string | `aberta`, `em_analise`, `resolvida`, `descartada`. Índice em `status`. |
| resolvida_por, resolvida_em | null | |
| timestamps | | |

**`acoes_moderacao`**: histórico do que a moderação fez. Colunas `moderador_id`, `user_id` (alvo), `denuncia_id` (null), `acao` (`advertencia`, `suspensao`, `banimento`, `remocao_conteudo`, `reativacao`), `motivo`, `created_at`. É a trilha de auditoria caso alguém conteste uma punição.

**`documentos_legais`**: `tipo` (`termos_uso`, `privacidade`), `versao`, `conteudo`, `publicado_em`.
**`consentimentos`**: `user_id`, `documento_legal_id`, `aceito_em`, `ip`. Prova o aceite de cada versão (LGPD) e permite pedir novo aceite quando o texto mudar.

**Exclusão de conta (LGPD):** apagar a conta remove presenças, curtidas, seguidores, bloqueios e contas sociais, e **anonimiza** os dados em `users` (nome, e-mail, telefone, Instagram). Denúncias e ações de moderação ficam, com o usuário anonimizado, para não perder o histórico de abuso.

### 3.5 Métricas

**`visualizacoes_evento`**: alimenta o "120 pessoas viram este evento", que faz o termômetro funcionar com poucos dados.
| Coluna | Tipo | Observação |
|---|---|---|
| evento_id | bigint | |
| visitante_hash | string(64) | Hash do usuário, ou do dispositivo para quem não está logado. Não guarda IP. |
| dia | date | |

Chave única `(evento_id, visitante_hash, dia)`: conta pessoas por dia, não cliques. A gravação é um `INSERT IGNORE` e só incrementa `eventos.total_visualizacoes` quando a linha é nova. Se o volume crescer, passa para a fila.

### 3.6 Tabelas do Laravel
`users`, `personal_access_tokens` (Sanctum), `cache`, `jobs`, `failed_jobs` e `notifications`. As tabelas de passkeys e 2FA do boilerplate ficam para o **painel**. O app do usuário entra por Google ou telefone.

## 4. Cálculos (não são tabelas)

**Termômetro (0 a 100)**: recalculado em fila quando há presença nova, de hora em hora no dia do evento e uma vez por dia nos demais. Primeira versão:

| Sinal | Peso inicial |
|---|---|
| Presenças `vou` (+ metade das `talvez`) comparadas à média do próprio local | 50% |
| Visualizações únicas comparadas à média do local | 25% |
| Histórico do local (média de presenças nos eventos passados) | 25% |

Comparar com a média **do mesmo local** é o que faz um bar pequeno lotado aparecer como "cheio". Os pesos ficam em `config/` para ajustar sem deploy de código novo. Nas faixas da tela: até 33 "tranquilo", de 34 a 66 "movimentado", acima de 66 "vai lotar".

Como cada sinal vira um número de 0 a 1 (`App\Support\Termometro`):
- **Sinal = valor ÷ (2 × média)**, limitado a 1. Igual à média dá 0,5; o dobro ou mais dá 1.
- **Médias do local:** últimos 20 eventos publicados do local que já começaram, nos últimos 12 meses. O histórico compara a média do local com a média da cidade no mesmo período.
- **Pouco histórico:** a média é suavizada com uma referência (15 presenças e 80 visualizações), que vale 3 eventos. Um local novo começa na referência, e um único evento fraco não deixa o próximo "lotado".
- **Vazio** ("esquentando") enquanto o evento não tiver 3 presenças ou 20 visualizações.
- **Quando recalcula:** job `RecalcularTermometro` (único por evento) ao confirmar ou desfazer presença; comando `eventos:termometro` de hora em hora para os eventos das próximas 24 horas, e `eventos:termometro --todos` às 4h30 para todos os que não terminaram.

Todos esses números ficam em `config/eventos.php` (`termometro`).

**Perfil do público:** `GROUP BY` de gênero e faixa etária (calculada a partir de `idade`) em `presencas` (status `vou` e `talvez`). Regras de anonimato:
- só aparece com **10 ou mais** presenças (configurável);
- percentuais arredondados de 5 em 5;
- uma faixa com menos de 3 pessoas entra em "outros", para ninguém ser identificado.

## 5. Fica para depois

| Funcionalidade | O que muda no banco |
|---|---|
| Check-in "estou aqui" | Novo status em `presencas` e coluna `checkin_em` |
| Match de rolê | Tabela `interesses` (de, para, evento), com aviso só quando for mútuo |
| Grupos de amigos | `grupos`, `grupo_membros`, `grupo_votos` |
| Avaliações pós-evento | `avaliacoes` (som, lotação, preço, fila) + fotos |
| Painel dos locais | `local_usuarios` (quem administra cada local) e planos/assinaturas |
| Push | `inscricoes_push` (Web Push agora, tokens Expo depois) |
| Cupons e ingressos | Tabelas próprias na fase 2 |

## 6. Decisões tomadas

| Data | Decisão |
|---|---|
| 12/12/2026 | Banco **MySQL 8.4** em vez de PostgreSQL. O MySQL é o banco que o time conhece e o boilerplate já usa, e os recursos espaciais dele bastam para o MVP. |
| 12/12/2026 | Faixas etárias **configuráveis**. A presença guarda a idade, e a API só devolve faixas. |
| 12/12/2026 | Gêneros: `mulher`, `homem`, `nao_binario`, `prefiro_nao_dizer`. |
| 12/12/2026 | **Todo evento precisa de um local cadastrado.** Uma festa na praça vira o local "Praça X". |
| 12/12/2026 | O perfil do público aparece a partir de **10 presenças**. |
