import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { RouterProvider } from 'react-router';
import { Toaster } from 'sonner';
import { registerSW } from 'virtual:pwa-register';
import { ApiError } from '@/lib/api';
import { router } from '@/router';
import './app.css';

const queryClient = new QueryClient({
    defaultOptions: {
        queries: {
            // Erros 4xx (404, 401, 422) não melhoram tentando de novo.
            retry: (tentativas, erro) =>
                !(
                    erro instanceof ApiError &&
                    erro.status >= 400 &&
                    erro.status < 500
                ) && tentativas < 2,
            refetchOnWindowFocus: true,
        },
    },
});

registerSW({ immediate: true });

const raiz = document.getElementById('root');

if (raiz) {
    createRoot(raiz).render(
        <StrictMode>
            <QueryClientProvider client={queryClient}>
                <RouterProvider router={router} />
                <Toaster
                    theme="dark"
                    position="top-center"
                    toastOptions={{
                        className:
                            '!bg-surface-2 !border-border !text-foreground !rounded-2xl',
                    }}
                />
            </QueryClientProvider>
        </StrictMode>,
    );
}
