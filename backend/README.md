# Backend: App de Eventos

API `/api/v1` (consumida pelo PWA em `../frontend`) e painel administrativo (Inertia + React), em Laravel 13.
Criado a partir do boilerplate (github.com/pablolima1/boilerplate). As convenções estão em [`CLAUDE.md`](CLAUDE.md),
e o planejamento e a modelagem do banco em [`../docs/`](../docs/).

## Stack

| Camada        | Tecnologia                                                                                 |
| ------------- | ------------------------------------------------------------------------------------------ |
| Back-end      | Laravel 13 (PHP 8.3+), Fortify (login do painel, 2FA, passkeys), MySQL 8.4                 |
| Painel        | Inertia 3 + React 19 + TypeScript (client-side, sem SSR)                                   |
| UI            | Tailwind CSS v4, shadcn/ui, ícones Lucide, gráficos com Recharts                           |
| Rotas tipadas | Laravel Wayfinder (`@/actions/...`, `@/routes/...`)                                        |
| DTOs e tipos  | spatie/laravel-data + laravel-typescript-transformer → `resources/js/types/generated.d.ts` |
| Qualidade     | Pest 4, Larastan (nível **max**), Pint, Vite+ (oxlint + oxfmt), `tsc`, Vitest              |

## Setup local

O `compose.yaml` fica na **raiz do repositório**. Rode os comandos a partir dela:

```bash
cp backend/.env.example backend/.env

docker compose up -d mysql
docker compose run --rm --no-deps app bash -c "composer install && npm ci && php artisan key:generate"
docker compose up -d                          # servidor + Vite + fila + logs
docker compose exec app php artisan migrate --seed
```

- Painel: http://localhost:8092 (login de desenvolvimento: `teste@exemplo.com.br` / `password`)
- Vite: porta 5175
- MySQL no host: `localhost:33072` (usuário `root`, senha `root`, banco `app_eventos`)

## Comandos principais

Rode dentro do container (`docker compose exec app <comando>`):

| Comando          | O que faz                                                                              |
| ---------------- | -------------------------------------------------------------------------------------- |
| `composer check` | Pint (`--test`), Larastan e Pest. **Rode antes de concluir qualquer tarefa.**          |
| `composer fix`   | Corrige o estilo PHP (Pint) e regenera os tipos TS                                     |
| `composer types` | Regenera `resources/js/types/generated.d.ts` (DTOs e enums)                            |
| `npm run check`  | `tsc`, oxlint, oxfmt (`--check`) e Vitest. **Rode antes de concluir qualquer tarefa.** |
| `npm run fix`    | Corrige lint e formatação do front                                                     |
| `npm run build`  | Build de produção (assets, rotas do Wayfinder e service worker)                        |

O GitHub Actions (`../.github/workflows/ci.yml`) roda tudo isso, mais o build, em todo push e PR que mexa em `backend/`.

## Arquitetura

Estrutura padrão do Laravel, com camadas de **Services** e **Repositories**:

```
app/
  Data/           DTOs laravel-data (geram tipos TS)
  Enums/          enums (#[TypeScript] → tipos TS)
  Http/
    Controllers/  finos: Form Request → Policy → Service → Inertia/JSON
    Requests/     toda validação aqui
  Models/  Policies/  Rules/
  Repositories/
    Contracts/    interfaces (#[Bind] → implementação)
    Eloquent/     queries e persistência
  Services/       regras de negócio (um por recurso), usam os repositórios
  Support/        helpers (Documento, Money, Telefone, Cep)
resources/js/     painel administrativo (pages/, components/, hooks/, lib/, types/)
```
