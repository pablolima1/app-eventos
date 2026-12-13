# CLAUDE.md: PWA do público

- **Stack:** React 19 + TypeScript + Vite+ (`vp`: oxlint, oxfmt, Vitest) + Tailwind v4 + React Router 8 +
  TanStack Query 5 + motion + vite-plugin-pwa. Sem Inertia: tudo pela API `/api/v1` do `../backend`.
- **Tipos da API:** use `App.Data.*` e `App.Enums.*` (de `../backend/resources/js/types/generated.d.ts`). Mudou um
  DTO no backend? Rode `composer types` lá. Nunca redeclare esses tipos nem use `any`.
- **Chamadas à API** só por `src/lib/api.ts` e pelos hooks de `src/lib/consultas.ts`. Caminhos de tela só por
  `src/lib/rotas.ts`.
- **Mobile-first de verdade:** 360px de largura sem rolagem horizontal, toques de no mínimo 44px, ações principais
  embaixo (ao alcance do polegar), `pt-safe`/`pb-safe` para o notch, `inputMode`/`autoComplete` certos.
- **Imagens:** sempre pelo componente `Imagem` (srcset + `sizes` + cor de fundo) ou `CapaEvento`. Nada de `<img>`
  solto para capas.
- **Cores** só pelos tokens do tema em `src/app.css` (`bg-surface`, `text-muted`, `bg-primary`...).
- **Textos** em pt-BR, tom próximo e curto. Código em inglês, exceto nomes de negócio (`evento`, `presenca`).
- Antes de concluir: `docker compose exec frontend npm run check` e `npm run build` verdes. Lógica pura em `src/lib`
  ganha teste (`*.test.ts`).
