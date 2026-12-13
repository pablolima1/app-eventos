import path from 'node:path';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import { VitePWA } from 'vite-plugin-pwa';
import { defineConfig, lazyPlugins } from 'vite-plus';

export default defineConfig({
    plugins: lazyPlugins(() => [
        react({ compiler: true }),
        tailwindcss(),
        VitePWA({
            registerType: 'autoUpdate',
            injectRegister: false,
            manifest: {
                name: 'App Eventos',
                short_name: 'Eventos',
                description: 'O que vai rolar na cidade e quem vai.',
                lang: 'pt-BR',
                start_url: '/',
                scope: '/',
                display: 'standalone',
                orientation: 'portrait',
                background_color: '#0a0a0d',
                theme_color: '#0a0a0d',
                icons: [
                    {
                        src: '/icons/icon-192.png',
                        sizes: '192x192',
                        type: 'image/png',
                    },
                    {
                        src: '/icons/icon-512.png',
                        sizes: '512x512',
                        type: 'image/png',
                    },
                    {
                        src: '/icons/icon-maskable-512.png',
                        sizes: '512x512',
                        type: 'image/png',
                        purpose: 'maskable',
                    },
                ],
            },
            workbox: {
                globPatterns: ['**/*.{js,css,html,woff2,svg,png,ico}'],
                navigateFallback: '/index.html',
                cleanupOutdatedCaches: true,
                clientsClaim: true,
                runtimeCaching: [
                    {
                        // Capas e fotos: arquivos imutáveis (cada upload ganha uma pasta nova).
                        urlPattern: ({ url }) =>
                            url.pathname.startsWith('/storage/'),
                        handler: 'CacheFirst',
                        options: {
                            cacheName: 'imagens',
                            expiration: {
                                maxEntries: 300,
                                maxAgeSeconds: 60 * 60 * 24 * 30,
                            },
                            cacheableResponse: { statuses: [0, 200] },
                        },
                    },
                    {
                        // Agenda: sempre tenta a rede, mas abre sem internet com a última versão.
                        urlPattern: ({ url, request }) =>
                            request.method === 'GET' &&
                            /\/api\/v1\/(eventos|cidades|categorias)/.test(
                                url.pathname,
                            ),
                        handler: 'NetworkFirst',
                        options: {
                            cacheName: 'agenda',
                            networkTimeoutSeconds: 4,
                            expiration: {
                                maxEntries: 100,
                                maxAgeSeconds: 60 * 60 * 24,
                            },
                        },
                    },
                ],
            },
        }),
    ]),
    resolve: {
        alias: { '@': path.resolve(import.meta.dirname, 'src') },
    },
    server: process.env.VITE_IN_DOCKER
        ? {
              host: '0.0.0.0',
              port: Number(process.env.VITE_PORT ?? 5176),
              strictPort: true,
          }
        : { port: 5176 },
    test: {
        environment: 'node',
    },
    lint: {
        ignorePatterns: ['node_modules/**', 'dist/**', 'dev-dist/**'],
        options: {
            denyWarnings: true,
            typeAware: true,
        },
    },
    fmt: {
        printWidth: 80,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        singleAttributePerLine: false,
        htmlWhitespaceSensitivity: 'css',
        ignorePatterns: ['CLAUDE.md', 'dist/**', 'dev-dist/**'],
        sortTailwindcss: {
            functions: ['clsx', 'cn', 'cva'],
            stylesheet: 'src/app.css',
        },
    },
});
