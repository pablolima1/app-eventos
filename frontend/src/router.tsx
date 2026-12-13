import { createBrowserRouter, Outlet, ScrollRestoration } from 'react-router';
import { AppLayout } from '@/components/app-layout';
import AgendaPage from '@/pages/agenda';

function Raiz() {
    return (
        <>
            <ScrollRestoration />
            <Outlet />
        </>
    );
}

/** A agenda vem no pacote inicial; as outras telas carregam quando a pessoa abre. */
export const router = createBrowserRouter([
    {
        element: <Raiz />,
        children: [
            {
                element: <AppLayout />,
                children: [
                    { index: true, element: <AgendaPage /> },
                    {
                        path: 'meus-roles',
                        lazy: async () => ({
                            Component: (await import('@/pages/minha-agenda'))
                                .default,
                        }),
                    },
                    {
                        path: 'perfil',
                        lazy: async () => ({
                            Component: (await import('@/pages/perfil')).default,
                        }),
                    },
                ],
            },
            {
                path: 'e/:slug',
                lazy: async () => ({
                    Component: (await import('@/pages/evento')).default,
                }),
            },
            {
                path: 'entrar',
                lazy: async () => ({
                    Component: (await import('@/pages/entrar')).default,
                }),
            },
            {
                path: 'perfil/completar',
                lazy: async () => ({
                    Component: (await import('@/pages/completar-perfil'))
                        .default,
                }),
            },
            {
                path: '*',
                lazy: async () => ({
                    Component: (await import('@/pages/nao-encontrado')).default,
                }),
            },
        ],
    },
]);
