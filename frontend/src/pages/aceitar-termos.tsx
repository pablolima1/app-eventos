import { ScrollText } from 'lucide-react';
import { useState } from 'react';
import { Navigate, useNavigate, useSearchParams } from 'react-router';
import { toast } from 'sonner';
import { Botao } from '@/components/botao';
import { CaixaAceite } from '@/components/caixa-aceite';
import { ApiError } from '@/lib/api';
import {
    useAceitarTermos,
    useDocumentosLegais,
    usePerfil,
    useSair,
    versoesDos,
} from '@/lib/consultas';
import { destinoSeguro, rotas } from '@/lib/rotas';
import { useToken } from '@/lib/sessao';

/**
 * Aparece quando os termos ou a política mudam (ou quando o aceite do login não foi registrado).
 */
export default function AceitarTermosPage() {
    const navigate = useNavigate();
    const [params] = useSearchParams();
    const voltar = destinoSeguro(params.get('voltar'));
    const token = useToken();
    const perfil = usePerfil();
    const documentos = useDocumentosLegais();
    const aceitar = useAceitarTermos();
    const sair = useSair();
    const [marcada, setMarcada] = useState(false);

    if (token === null) {
        return <Navigate to={rotas.entrar(voltar)} replace />;
    }

    if (perfil.data && !perfil.data.termos_pendentes && !aceitar.isPending) {
        return <Navigate to={voltar} replace />;
    }

    const continuar = () => {
        if (!documentos.data) {
            return;
        }

        aceitar.mutate(versoesDos(documentos.data), {
            onSuccess: (atualizado) =>
                void navigate(
                    atualizado.perfil_completo
                        ? voltar
                        : rotas.completarPerfil(voltar),
                    { replace: true },
                ),
            onError: (erro) =>
                toast.error(
                    erro instanceof ApiError
                        ? (erro.campo('versoes') ?? erro.message)
                        : 'Não deu para continuar. Tente de novo.',
                ),
        });
    };

    return (
        <div className="mx-auto flex min-h-svh max-w-lg flex-col px-5 pt-safe pb-safe">
            <div className="flex-1 pt-10">
                <span className="flex size-14 items-center justify-center rounded-2xl bg-primary/15">
                    <ScrollText className="size-7 text-primary" />
                </span>
                <h1 className="mt-5 font-display text-4xl leading-tight font-extrabold tracking-tight">
                    Atualizamos nossos termos
                </h1>
                <p className="mt-3 text-muted">
                    Para continuar confirmando presença, leia e aceite a versão
                    atual dos documentos abaixo.
                </p>

                <ul className="mt-6 space-y-2 text-sm">
                    {documentos.data?.map((documento) => (
                        <li
                            key={documento.tipo}
                            className="rounded-2xl bg-surface px-4 py-3"
                        >
                            <span className="font-semibold">
                                {documento.titulo}
                            </span>{' '}
                            <span className="text-muted">
                                versão {documento.versao}
                            </span>
                        </li>
                    ))}
                </ul>
            </div>

            <div className="space-y-4 pt-8 pb-4">
                <CaixaAceite marcada={marcada} onMudar={setMarcada} />
                <Botao
                    tamanho="lg"
                    className="w-full"
                    disabled={!marcada || !documentos.data}
                    carregando={aceitar.isPending}
                    onClick={continuar}
                >
                    Aceitar e continuar
                </Botao>
                <Botao
                    variante="fantasma"
                    className="w-full text-muted"
                    carregando={sair.isPending}
                    onClick={() =>
                        sair.mutate(undefined, {
                            onSettled: () =>
                                void navigate(rotas.agenda, { replace: true }),
                        })
                    }
                >
                    Agora não (sair da conta)
                </Botao>
            </div>
        </div>
    );
}
