import {
    ChevronRight,
    Download,
    FileText,
    LogIn,
    LogOut,
    Megaphone,
    Share2,
    ShieldCheck,
    Trash2,
    UserPlus,
    Ban,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { Link, useNavigate } from 'react-router';
import { toast } from 'sonner';
import { Botao, Girando } from '@/components/botao';
import { FotoPerfil } from '@/components/foto-perfil';
import { EstadoVazio } from '@/components/estado-vazio';
import { Painel } from '@/components/painel';
import { PerfilForm } from '@/components/perfil-form';
import {
    baixarMeusDados,
    useExcluirConta,
    usePerfil,
    useSair,
} from '@/lib/consultas';
import { compartilharConvite } from '@/lib/convite';
import { cn } from '@/lib/utils';
import { rotas } from '@/lib/rotas';
import { useToken } from '@/lib/sessao';

export default function PerfilPage() {
    const token = useToken();
    const perfil = usePerfil();
    const sair = useSair();

    if (token === null) {
        return (
            <div className="pt-safe">
                <EstadoVazio
                    icone={LogIn}
                    titulo="Você ainda não entrou"
                    texto="Entre com seu celular para confirmar presença e ver quem vai."
                >
                    <Link
                        to={rotas.entrar(rotas.perfil)}
                        className="rounded-2xl bg-primary px-6 py-3.5 font-semibold text-primary-foreground"
                    >
                        Entrar
                    </Link>
                </EstadoVazio>
            </div>
        );
    }

    if (!perfil.data) {
        return (
            <div className="flex justify-center py-24">
                <Girando className="text-muted" />
            </div>
        );
    }

    return (
        <div className="px-5 pt-safe">
            <header className="flex items-center gap-4 pt-6 pb-8">
                <FotoPerfil perfil={perfil.data} />
                <div className="min-w-0">
                    <h1 className="truncate font-display text-2xl font-bold">
                        {perfil.data.nome || 'Seu perfil'}
                    </h1>
                    <p className="text-sm text-muted">
                        {perfil.data.telefone ?? perfil.data.email}
                    </p>
                </div>
            </header>

            <PerfilForm
                perfil={perfil.data}
                modo="editar"
                rotuloBotao="Salvar"
                onSalvo={() => toast.success('Perfil atualizado')}
            />

            <section className="mt-10">
                <h2 className="mb-2 text-sm font-semibold text-muted">
                    Pessoas
                </h2>
                <ul className="divide-y divide-border overflow-hidden rounded-2xl bg-surface">
                    <Item
                        icone={Share2}
                        onClick={() =>
                            void compartilharConvite(perfil.data.public_id)
                        }
                    >
                        Convidar amigos
                    </Item>
                    <Item icone={UserPlus} para={rotas.seguidores}>
                        Seguidores
                    </Item>
                    <Item icone={Users} para={rotas.seguindo}>
                        Quem você segue
                    </Item>
                    <Item icone={Ban} para={rotas.bloqueados}>
                        Bloqueados
                    </Item>
                </ul>
            </section>

            <section className="mt-10">
                <h2 className="mb-2 text-sm font-semibold text-muted">
                    Eventos
                </h2>
                <ul className="divide-y divide-border overflow-hidden rounded-2xl bg-surface">
                    <Item icone={Megaphone} para={rotas.divulgar}>
                        Divulgue seu evento
                    </Item>
                </ul>
            </section>

            <SecaoPrivacidade />

            <Botao
                variante="fantasma"
                className="mt-6 mb-8 w-full text-danger"
                carregando={sair.isPending}
                onClick={() => sair.mutate()}
            >
                <LogOut className="size-5" /> Sair
            </Botao>
        </div>
    );
}

/** Documentos e direitos da LGPD: ler os termos, baixar os dados e excluir a conta. */
function SecaoPrivacidade() {
    const navigate = useNavigate();
    const excluir = useExcluirConta();
    const [baixando, setBaixando] = useState(false);
    const [confirmar, setConfirmar] = useState(false);

    const baixar = () => {
        setBaixando(true);
        baixarMeusDados()
            .then(() => toast.success('Arquivo baixado'))
            .catch(() => toast.error('Não deu para baixar. Tente de novo.'))
            .finally(() => setBaixando(false));
    };

    return (
        <section className="mt-10">
            <h2 className="mb-2 text-sm font-semibold text-muted">
                Privacidade
            </h2>
            <ul className="divide-y divide-border overflow-hidden rounded-2xl bg-surface">
                <Item icone={FileText} para={rotas.termos}>
                    Termos de uso
                </Item>
                <Item icone={ShieldCheck} para={rotas.privacidade}>
                    Política de privacidade
                </Item>
                <Item icone={Download} onClick={baixar} carregando={baixando}>
                    Baixar meus dados
                </Item>
                <Item icone={Trash2} onClick={() => setConfirmar(true)} perigo>
                    Excluir conta
                </Item>
            </ul>

            <Painel
                aberto={confirmar}
                onFechar={() => setConfirmar(false)}
                titulo="Excluir sua conta?"
            >
                <p className="text-muted">
                    Suas presenças, quem você segue e seus bloqueios são
                    apagados, e seus dados pessoais deixam de existir no app.
                    Não dá para desfazer.
                </p>
                <p className="mt-3 text-muted">
                    Se quiser uma cópia, baixe seus dados antes.
                </p>
                <div className="mt-6 space-y-2">
                    <Botao
                        tamanho="lg"
                        className="w-full bg-danger shadow-danger/40"
                        carregando={excluir.isPending}
                        onClick={() =>
                            excluir.mutate(undefined, {
                                onSuccess: () => {
                                    toast.success('Sua conta foi excluída.');
                                    void navigate(rotas.agenda, {
                                        replace: true,
                                    });
                                },
                                onError: () =>
                                    toast.error(
                                        'Não deu para excluir. Tente de novo.',
                                    ),
                            })
                        }
                    >
                        Excluir minha conta
                    </Botao>
                    <Botao
                        variante="fantasma"
                        className="w-full"
                        onClick={() => setConfirmar(false)}
                    >
                        Cancelar
                    </Botao>
                </div>
            </Painel>
        </section>
    );
}

function Item({
    icone: Icone,
    para,
    onClick,
    carregando = false,
    perigo = false,
    children,
}: {
    icone: LucideIcon;
    para?: string;
    onClick?: () => void;
    carregando?: boolean;
    perigo?: boolean;
    children: ReactNode;
}) {
    const classe = cn(
        'flex min-h-13 w-full items-center gap-3 px-4 text-left font-medium active:bg-surface-2 disabled:opacity-60',
        perigo && 'text-danger',
    );
    const conteudo = (
        <>
            {carregando ? (
                <Girando className="size-5" />
            ) : (
                <Icone className="size-5 shrink-0" />
            )}
            <span className="flex-1">{children}</span>
            {para && <ChevronRight className="size-5 text-muted" />}
        </>
    );

    return (
        <li>
            {para ? (
                <Link to={para} className={classe}>
                    {conteudo}
                </Link>
            ) : (
                <button
                    type="button"
                    onClick={onClick}
                    disabled={carregando}
                    className={classe}
                >
                    {conteudo}
                </button>
            )}
        </li>
    );
}
