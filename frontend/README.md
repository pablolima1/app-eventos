# PWA do público

App que as pessoas usam no celular: agenda da cidade, página do evento, confirmar presença e ver quem vai.
Consome a API `/api/v1` do `backend/`. É um PWA (instalável, abre sem internet com a última agenda vista).

## Rodar

Pela raiz do repositório, `docker compose up -d` sobe o PWA em http://localhost:5176. O container instala as
dependências na primeira vez. Comandos:

```bash
docker compose exec frontend npm run check   # TypeScript, lint, formatação e testes
docker compose exec frontend npm run fix     # corrige lint/formatação
docker compose exec frontend npm run build   # gera dist/ (com o service worker)
```

A API fica em `VITE_API_URL` (`.env`, veja `.env.example`). O backend precisa liberar a origem do PWA em
`CORS_ALLOWED_ORIGINS`.

### Testar no celular

No celular, `localhost` é o próprio celular. Use o IP do computador na rede (ex.: `http://192.168.0.10:5176`) e,
no `backend/.env`, ajuste `APP_URL` (as URLs das imagens usam ele) e `CORS_ALLOWED_ORIGINS` para o mesmo IP.
`VITE_API_URL` também precisa apontar para o IP.

### Login

O código de 6 dígitos ainda não é enviado por SMS: ele aparece no log do backend.

```bash
docker compose exec app grep "Código de login" storage/logs/laravel.log | tail -1
```

## Estrutura

| Pasta            | Conteúdo                                                                                    |
| ---------------- | ------------------------------------------------------------------------------------------- |
| `src/pages`      | Uma tela por arquivo (as rotas ficam em `src/router.tsx`)                                   |
| `src/components` | Componentes reutilizáveis (`imagem`, `evento-card`, `arrastar-para-confirmar`, `painel`...) |
| `src/lib`        | API, sessão, consultas (TanStack Query), formatadores e rotas                               |

Os tipos dos dados vêm do backend (`App.Data.*`, `App.Enums.*`, gerados por `composer types`), sem redeclarar.
