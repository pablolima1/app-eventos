# Marca

Símbolo: pino de mapa com um check (check-in, "tô indo"), nas cores do app: coral `#ff5533` sobre `#0a0a0d`.
Ainda sem o nome escrito: ele entra quando o nome do app for decidido.

| Arquivo | Uso |
|---|---|
| `logo.svg` | Ícone com fundo escuro e cantos arredondados (é o `favicon.svg` do PWA e do painel) |
| `logo-512.png`, `logo-1024.png` | O mesmo ícone em PNG, para redes sociais, lojas e materiais |
| `simbolo.svg`, `simbolo-512.png`, `simbolo-1024.png` | Só o pino, com fundo transparente, para usar sobre fotos ou fundos claros |
| `logo-quadrado.svg` | Fundo sem cantos arredondados (o iPhone arredonda o `apple-touch-icon.png` sozinho) |
| `logo-maskable.svg` | Pino menor, dentro da área segura do ícone *maskable* do Android |

Os PNGs e o `favicon.ico` (16, 32 e 48 px) foram gerados destes SVGs pelo Chrome (canvas). Se mudar um SVG, gere os
PNGs de novo e copie para `frontend/public/` e `backend/public/`.
