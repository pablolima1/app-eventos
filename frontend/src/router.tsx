import {
    createBrowserRouter,
    Navigate,
    Outlet,
    ScrollRestoration,
    useLocation,
} from 'react-router';
import { AppLayout } from '@/components/app-layout';
import { usePerfil } from '@/lib/consultas';
import { rotas, telasLivresDeAceite } from '@/lib/rotas';
import AgendaPage from '@/pages/agenda';

function Raiz() {
    const perfil = usePerfil();
    const { pathname, search } = useLocation();

    // Termos ou política mudaram: pede o novo aceite antes de seguir usando a conta.
    if (
        perfil.data?.termos_pendentes &&
        !telasLivresDeAceite.includes(pathname)
    ) {
        return <Navigate to={rotas.aceitarTermos(pathname + search)} replace />;
    }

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
                path: 'perfil/seguindo',
                lazy: async () => ({
                    Component: (await import('@/pages/pessoas')).SeguindoPage,
                }),
            },
            {
                path: 'perfil/seguidores',
                lazy: async () => ({
                    Component: (await import('@/pages/pessoas')).SeguidoresPage,
                }),
            },
            {
                path: 'convite/:publicId',
                lazy: async () => ({
                    Component: (await import('@/pages/convite')).default,
                }),
            },
            {
                path: 'perfil/bloqueados',
                lazy: async () => ({
                    Component: (await import('@/pages/pessoas')).BloqueadosPage,
                }),
            },
            {
                path: 'divulgar',
                lazy: async () => ({
                    Component: (await import('@/pages/divulgar')).default,
                }),
            },
            {
                path: 'termos',
                lazy: async () => ({
                    Component: (await import('@/pages/documento-legal'))
                        .TermosPage,
                }),
            },
            {
                path: 'privacidade',
                lazy: async () => ({
                    Component: (await import('@/pages/documento-legal'))
                        .PrivacidadePage,
                }),
            },
            {
                path: 'termos/aceitar',
                lazy: async () => ({
                    Component: (await import('@/pages/aceitar-termos')).default,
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
