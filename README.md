# App de Eventos (nome provisório)

App de eventos da cidade, com rede social de presença. Cidade piloto: Pedro Leopoldo (RMBH).

| Pasta | Conteúdo |
|---|---|
| `backend/` | Laravel 13: API `/api/v1` + painel administrativo (Inertia + React) |
| `frontend/` | PWA React + TypeScript do usuário final |
| `docs/` | Planejamento e decisões (comece por [`docs/PLANO.md`](docs/PLANO.md)) |

Abra esta pasta raiz no VS Code para trabalhar no backend e no frontend ao mesmo tempo.

## Subir o ambiente

O `compose.yaml` fica aqui na raiz. Na primeira vez, siga o setup em [`backend/README.md`](backend/README.md). Depois:

```bash
docker compose up -d
```

- App do público (PWA): http://localhost:5176
- Painel administrativo: http://localhost:8092
- MySQL: `localhost:33072` (usuário `root`, senha `root`, banco `app_eventos`)

Na primeira vez, o container do PWA instala as dependências sozinho (leva um minuto). Detalhes em
[`frontend/README.md`](frontend/README.md).
