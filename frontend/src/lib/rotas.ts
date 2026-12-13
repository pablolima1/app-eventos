/** Caminhos das telas. Use sempre estas funções em vez de escrever a URL. */
export const rotas = {
    agenda: '/',
    minhaAgenda: '/meus-roles',
    perfil: '/perfil',
    completarPerfil: (voltar?: string) =>
        voltar
            ? `/perfil/completar?voltar=${encodeURIComponent(voltar)}`
            : '/perfil/completar',
    entrar: (voltar?: string) =>
        voltar ? `/entrar?voltar=${encodeURIComponent(voltar)}` : '/entrar',
    evento: (slug: string) => `/e/${slug}`,
};

/** Só aceita voltar para uma tela do próprio app (evita redirecionar para outro site). */
export function destinoSeguro(voltar: string | null): string {
    return voltar && voltar.startsWith('/') && !voltar.startsWith('//')
        ? voltar
        : rotas.agenda;
}
