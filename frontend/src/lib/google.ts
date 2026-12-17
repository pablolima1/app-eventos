/**
 * "Entrar com Google" pelo Google Identity Services (GIS). O script devolve um ID token, que a
 * API confere em /auth/google. Sem VITE_GOOGLE_CLIENT_ID o botão não aparece.
 */
export const GOOGLE_CLIENT_ID = import.meta.env.VITE_GOOGLE_CLIENT_ID ?? '';

const SCRIPT_URL = 'https://accounts.google.com/gsi/client';

type RespostaCredencial = { credential?: string };

type OpcoesBotao = {
    type?: 'standard' | 'icon';
    theme?: 'outline' | 'filled_blue' | 'filled_black';
    size?: 'large' | 'medium' | 'small';
    text?: 'signin_with' | 'signup_with' | 'continue_with' | 'signin';
    shape?: 'rectangular' | 'pill' | 'circle' | 'square';
    logo_alignment?: 'left' | 'center';
    width?: number;
    locale?: string;
};

type GoogleId = {
    initialize: (opcoes: {
        client_id: string;
        callback: (resposta: RespostaCredencial) => void;
        ux_mode?: 'popup' | 'redirect';
        use_fedcm_for_button?: boolean;
    }) => void;
    renderButton: (elemento: HTMLElement, opcoes: OpcoesBotao) => void;
};

declare global {
    interface Window {
        google?: { accounts?: { id?: GoogleId } };
    }
}

let carregando: Promise<GoogleId> | null = null;

/** Carrega o script do Google uma vez só. */
export function carregarGoogle(): Promise<GoogleId> {
    carregando ??= new Promise<GoogleId>((resolve, reject) => {
        const pronto = () => {
            const id = window.google?.accounts?.id;

            if (id) {
                resolve(id);
            } else {
                reject(new Error('Google Identity Services indisponível.'));
            }
        };

        if (window.google?.accounts?.id) {
            pronto();

            return;
        }

        const script = document.createElement('script');
        script.src = SCRIPT_URL;
        script.async = true;
        script.onload = pronto;
        script.onerror = () => {
            carregando = null;
            reject(new Error('Não foi possível carregar o login do Google.'));
        };
        document.head.appendChild(script);
    });

    return carregando;
}
