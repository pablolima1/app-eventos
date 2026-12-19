# Plano do Projeto: App de Eventos (nome provisório)

> Última atualização: 13/12/2026
> Cidade piloto: **Pedro Leopoldo (RMBH)**, com expansão gradual para outras cidades.

## 1. A ideia

Um app voltado para o celular que mostra **os eventos da cidade** (data, local, atrações) e funciona como uma **rede social de presença**:

- A pessoa sinaliza que **vai** a um evento, de forma **anônima** (só gênero e faixa etária entram nas estatísticas) ou **aberta** (perfil visível).
- Outras pessoas podem curtir e interagir com essa sinalização.
- Com isso, todo mundo sabe **qual evento vai estar mais cheio** e qual é o perfil do público, e pode descobrir se alguém do seu interesse vai estar lá.
- **Monetização:** bares, locais e produtores pagam para divulgar e se destacar.

## 2. Stack decidida

| Camada | Agora (MVP / validação) | Depois (app nativo) |
|---|---|---|
| Backend / API | **Laravel 13** + Sanctum (API `/api/v1`) | O mesmo, sem reescrever |
| Painel administrativo | Laravel + React + **Inertia** (a partir do boilerplate) | Continua igual |
| App do usuário | **React + TypeScript como PWA** (Vite, vite-plugin-pwa, TanStack Query) | **React Native com Expo** |
| Banco | **MySQL 8.4** (com índice espacial para a busca por distância) | O mesmo |
| Infra inicial | VPS (Hetzner/DigitalOcean) + Forge, ou Laravel Cloud | Escala horizontal |

**Por que Laravel também para escalar:** Octane, Filas + Horizon, Redis, Reverb (tempo real), réplicas de leitura e API stateless atrás de um load balancer. Se um ponto específico virar gargalo, extraímos só aquele serviço.

### Estrutura de pastas
```
app-eventos/
├── backend/    → Laravel (API do app + painel administrativo com Inertia)
├── frontend/   → PWA React do usuário final (consome /api/v1)
└── docs/       → planejamento e decisões
```
No futuro entra `mobile/` (Expo), reaproveitando tipos, clientes da API e lógica do `frontend/`.

**Por que separar backend e frontend:** o PWA precisa consumir a API exatamente como o app nativo vai consumir. Isso garante que a migração para React Native seja só trocar a camada visual. Além disso, o PWA pode ser publicado como site estático (CDN), separado do servidor.

### Regras de arquitetura (desde o dia 1)
1. `cidade_id` (ou região) nas tabelas principais, para a expansão.
2. API **stateless** com tokens do Sanctum. Nada de sessão no app do usuário.
3. API **versionada** (`/api/v1`).
4. Arquivos no **S3 ou Cloudflare R2**, nunca no disco do servidor.
5. Tudo que for lento vai para **fila** (e-mails, notificações, imagens).
6. Regras de negócio em **Actions/Services**, fora dos controllers.

## 3. ⚠️ Alertas

### Login com Instagram não é viável
A Meta desligou a Instagram Basic Display API (dez/2024). A API atual só aceita contas comerciais ou de criador.
**Solução:** login com **Google, Apple ou telefone** (SMS/WhatsApp), e campo **@ do Instagram** no perfil com o botão "ver Instagram". O telefone ajuda contra contas falsas.

### Segurança e privacidade (LGPD)
Mostrar onde uma pessoa vai estar, numa cidade pequena, abre espaço para perseguição e assédio. Regras:
- **Presença anônima é o padrão.** Na presença aberta, a pessoa escolhe quem vê: todos, quem ela segue ou conexões mútuas.
- **Anonimato real:** o perfil do público (gênero e faixa etária) só aparece a partir de **N confirmações (ex.: 10)**, sempre em **faixas** (18–24, 25–34...), nunca idade exata.
- **Bloquear e ocultar** a presença para usuários específicos.
- **Somente maiores de 18 anos.**
- **Denúncia e moderação** desde o MVP.
- **Interesse só aparece se for mútuo** (Match de rolê).

### Push no iPhone (limitação do PWA)
O push no iOS só funciona se o usuário adicionar o app à tela inicial. Incentivar com tutorial e usar e-mail/WhatsApp como reserva. Se o engajamento depender muito disso, é motivo para antecipar o app nativo.

## 4. Funcionalidades sugeridas

### Núcleo
- **Termômetro do evento** ("vai estar cheio"), com base em confirmações, check-ins e histórico do local. **É o principal diferencial.**
- **Vou / Talvez / Estou aqui** (check-in por geolocalização com o app aberto): "32 pessoas aqui agora".
- **Perfil do público agregado:** "60% mulheres, maioria entre 25 e 34 anos".
- **Filtros:** Hoje, Fim de semana, Gratuito, Estilo musical, Perto de mim.

### Social
- **Match de rolê:** marcar discretamente interesse em encontrar alguém. Só avisa se for mútuo.
- **Rolês com amigos:** grupo com votação entre eventos.
- **Seguir pessoas e locais**, respeitando a privacidade de cada um.
- **Depois do evento:** nota (som, lotação, preço, fila) e fotos, que viram a reputação do local.

### Crescimento
- **Compartilhar no Story:** imagem gerada com "Eu vou! 🎉 [evento] · 47 confirmados" e link (Web Share API). **Principal motor de crescimento.**
- **Link do evento abre sem login.** O login só é pedido para confirmar presença.
- **Convidar amigos** pelo WhatsApp.

### Lembretes
- "Seu evento começa em 2h" e "Seus amigos confirmaram presença no evento X".

### Ideias em aberto (anotadas em 2026-12-13, para implementar aos poucos)

O social deve ser um ponto **muito forte** do app, além da agenda de bares, eventos e restaurantes.

- [x] **Foto de perfil:** feita em 2026-12-17. Recorte quadrado no aparelho, WebP de 512 px no disco público (`avatares/`); trocar, remover, e a moderação apaga o arquivo. Fotos de postagens: avaliar Cloudflare R2 quando o volume crescer (o código já usa `Storage::disk(Imagem::DISCO)`).
- **Grupos de amigos de rolê:** grupo para combinar aonde ir (já citado acima, com votação entre eventos).
- **Fotos do local por quem está lá:** postar foto só para quem estiver no raio do local, conferido pela geolocalização. No iPhone a checagem pode não funcionar no PWA por enquanto; decidir se o iPhone fica sem postar ou posta sem a trava até o app nativo.
- **Comentários nas postagens**, com denúncia e moderação reaproveitando a fila que já existe.
- **Gamificação:** pontos por presença, check-in e fotos, e títulos por local ("Rei do Camorê", "Rainha do ...") para quem mais frequenta. Definir regras que não premiem spam nem check-in falso.
- **Bares e restaurantes abertos sem evento especial** (decidido em 2026-12-18: bares e restaurantes; o local vira a base e o evento é o destaque da noite):
  - [x] **Parte 1, feita em 2026-12-18:** horário semanal no cadastro do local (`local_horarios`, vários intervalos por dia, fechar depois da meia-noite conta no dia em que abre) e "Abertos agora" na aba Hoje do PWA (`GET /api/v1/locais/abertos`), com ficha do local (horário da semana, endereço, como chegar, evento de hoje). Entra quem tem horário: casa que só abre em dia de evento fica sem horário. Ainda sem presença.
  - [x] **Parte 2, feita em 2026-12-18:** cada abertura do horário vira um evento do tipo `funcionamento` (coluna `eventos.tipo`), gerado para os próximos 14 dias ao salvar o local e todo dia às 4h (`eventos:funcionamento`). A noite tem presença, termômetro (comparado só com outras noites), "quem vai", público, Story e o horário da semana na página. Um evento especial publicado no mesmo horário substitui a noite e herda as presenças. Noite que sai do horário com presença fica cancelada, sem presença é apagada. As noites não aparecem na lista de eventos da agenda nem no painel, e não são editáveis (muda-se o horário do local).
  - [x] **Agenda, feita em 2026-12-19:** o horário de funcionamento é o evento principal do local, tratado como evento para todo o social. Em "Fim de semana" e "Próximos" os locais abertos entram na lista (de dia ou de noite), por dia: primeiro os eventos especiais (selo "Com atração"), depois os locais abertos em linha compacta ("Aberto" ou "Agora"), pelos mais confirmados. Filtro "Com atração" mostra só os especiais. Em "Hoje" seguem na faixa "Abertos agora". Amigos na agenda (2026-12-19): logado, cada card mostra "Ana e mais 2 amigos vão" com avatares (quem a pessoa segue, com presença "vou" visível para ela pela mesma regra do "quem vai"), e em cada dia os eventos e locais aonde vão mais amigos sobem, também em "Abertos agora".
  - [x] **Parte 3a, feita em 2026-12-19:** exceções por data no cadastro do local (`local_excecoes`: fechado ou horário especial, com motivo), que valem no lugar do horário da semana na geração dos horários e em "Abertos agora" (horário especial também abre local sem horário na semana). Horário que muda no mesmo dia ajusta o evento e mantém as presenças; dia fechado cancela (com presença) ou apaga. "Chegou e estava fechado? Avise" na página do horário vira denúncia `local_fechado` na fila de moderação, com link para o local no painel.
  - [ ] **Parte 3b:** painel dos locais para os parceiros manterem o próprio horário e as exceções (decidir como o parceiro ganha acesso).

## 5. Monetização

| Fonte | Como funciona |
|---|---|
| Plano para estabelecimentos | Perfil verificado, eventos ilimitados, fotos, cardápio, reservas |
| Destaque pago | Topo de "Hoje", banner, notificação para seguidores do local |
| Painel de dados para o local | Perfil de público (gênero, idade, cidade de origem), algo que os locais não têm hoje |
| Lista VIP / cupons | O local paga por pessoa que usou o cupom |
| Venda de ingressos | Taxa por ingresso (fase 2, Pix via Mercado Pago/Asaas) |
| Promoters e produtores | Plano próprio para quem organiza em vários locais |

**Estratégia:** nos primeiros meses é grátis para os locais. Primeiro usuários, depois cobrança, já com dados de audiência na mão.

## 6. O maior risco: começar vazio

1. **Cadastrar os eventos manualmente no início** (agenda tirada do Instagram dos bares de Pedro Leopoldo, Lagoa Santa, Matozinhos e Confins). O painel precisa tornar isso **muito rápido**.
2. **Parceria com 5 a 10 locais** antes do lançamento.
3. **Termômetro funcionando com poucos dados:** histórico do local + interesse ("120 pessoas viram este evento").
4. **Lançar num fim de semana forte** (festa da cidade, feriado, evento grande).

## 7. Escopo do MVP

**Entra:**
- [x] Lista de eventos (Hoje e Próximos) + página do evento (atrações, local, mapa)
- [x] Login com Google ou código por e-mail (gratuito), perfil com @ do Instagram, gênero e faixa etária. O login por telefone já existe na API, mas fica escondido no PWA até haver provedor de SMS/WhatsApp (custo por mensagem)
- [x] Vou / Talvez (anônimo ou público)
- [x] Termômetro e perfil do público agregado
- [x] Compartilhar no Story
- [x] Painel administrativo: cidades, locais, eventos, atrações, moderação e denúncias, e painel inicial com os números da semana
- [x] "Divulgue seu evento": formulário aberto no app (bares, produtores e público) e fila de aprovação no painel
- [x] Termos de uso e política de privacidade (LGPD): aceite versionado, baixar meus dados e excluir conta. Textos em `backend/database/seeders/legal/`, a revisar por advogado antes do lançamento

**Fica para depois:** Match de rolê, check-in no local, grupos de amigos, avaliações, painel dos locais, cupons e ingressos.

**Pergunta que o MVP precisa responder:** as pessoas usam o app para decidir aonde ir?

## 8. Próximos passos

1. [ ] Definir o nome do app (a pasta `app-eventos` é provisória)
2. [x] Modelagem do banco: cidades, locais, eventos, atrações, presenças, seguidores, bloqueios, denúncias → [`MODELAGEM.md`](MODELAGEM.md)
3. [x] Criar o `backend/` a partir do boilerplate (Laravel 13 + React), com MySQL 8.4
4. [x] Criar o `frontend/` (React + TS + Vite + PWA): agenda, página do evento com arrastar para confirmar, login por código, perfil e meus rolês
5. [x] Docker Compose na raiz para subir tudo junto
