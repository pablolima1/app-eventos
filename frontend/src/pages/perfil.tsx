import { LogIn, LogOut } from 'lucide-react';
import { Link } from 'react-router';
import { toast } from 'sonner';
import { Avatar } from '@/components/avatar';
import { Botao, Girando } from '@/components/botao';
import { EstadoVazio } from '@/components/estado-vazio';
import { PerfilForm } from '@/components/perfil-form';
import { usePerfil, useSair } from '@/lib/consultas';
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
                <Avatar
                    nome={perfil.data.nome || '?'}
                    url={perfil.data.avatar_url}
                    semente={perfil.data.public_id}
                    className="size-16 text-xl"
                />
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
