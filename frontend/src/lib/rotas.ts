/** Caminhos das telas. Use sempre estas funções em vez de escrever a URL. */
export const rotas = {
    agenda: '/',
    minhaAgenda: '/meus-roles',
    perfil: '/perfil',
    seguindo: '/perfil/seguindo',
    seguidores: '/perfil/seguidores',
    bloqueados: '/perfil/bloqueados',
    completarPerfil: (voltar?: string) =>
        voltar
            ? `/perfil/completar?voltar=${encodeURIComponent(voltar)}`
            : '/perfil/completar',
    entrar: (voltar?: string) =>
        voltar ? `/entrar?voltar=${encodeURIComponent(voltar)}` : '/entrar',
    evento: (slug: string) => `/e/${slug}`,
    convite: (publicId: string) => `/convite/${publicId}`,
    divulgar: '/divulgar',
    termos: '/termos',
    privacidade: '/privacidade',
    aceitarTermos: (voltar?: string) =>
        voltar
            ? `/termos/aceitar?voltar=${encodeURIComponent(voltar)}`
            : '/termos/aceitar',
};

/** Telas que abrem mesmo com termos pendentes (para a pessoa conseguir ler e aceitar). */
export const telasLivresDeAceite = [
    '/termos',
    '/privacidade',
    '/termos/aceitar',
    '/entrar',
];

/** Só aceita voltar para uma tela do próprio app (evita redirecionar para outro site). */
export function destinoSeguro(voltar: string | null): string {
    return voltar && voltar.startsWith('/') && !voltar.startsWith('//')
        ? voltar
        : rotas.agenda;
}
