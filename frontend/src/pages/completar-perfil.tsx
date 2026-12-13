import { Navigate, useNavigate, useSearchParams } from 'react-router';
import { Girando } from '@/components/botao';
import { PerfilForm } from '@/components/perfil-form';
import { usePerfil } from '@/lib/consultas';
import { destinoSeguro, rotas } from '@/lib/rotas';
import { useToken } from '@/lib/sessao';

/** Logo depois do primeiro login: o mínimo para confirmar presença. */
export default function CompletarPerfilPage() {
    const navigate = useNavigate();
    const [params] = useSearchParams();
    const voltar = destinoSeguro(params.get('voltar'));
    const token = useToken();
    const perfil = usePerfil();

    if (token === null) {
        return <Navigate to={rotas.entrar(voltar)} replace />;
    }

    return (
        <div className="mx-auto min-h-svh max-w-lg px-5 pt-safe">
            <h1 className="pt-8 font-display text-4xl leading-tight font-extrabold tracking-tight">
                Quase lá
            </h1>
            <p className="mt-2 mb-8 text-muted">
                Só falta isso para você confirmar presença nos eventos.
            </p>

            {perfil.data ? (
                <PerfilForm
                    perfil={perfil.data}
                    modo="completar"
                    rotuloBotao="Continuar"
                    onSalvo={() => navigate(voltar, { replace: true })}
                />
            ) : (
                <div className="flex justify-center py-16">
                    <Girando className="text-muted" />
                </div>
            )}
        </div>
    );
}
