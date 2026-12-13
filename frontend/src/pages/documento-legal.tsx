import { ArrowLeft, FileText } from 'lucide-react';
import { useNavigate } from 'react-router';
import { Girando } from '@/components/botao';
import { EstadoVazio } from '@/components/estado-vazio';
import { useDocumentoLegal } from '@/lib/consultas';
import { rotas } from '@/lib/rotas';

/** Termos de uso ou política de privacidade em vigor. Abre sem login. */
export function DocumentoLegal({
    tipo,
}: {
    tipo: App.Enums.TipoDocumentoLegal;
}) {
    const navigate = useNavigate();
    const documento = useDocumentoLegal(tipo);

    const voltar = () => {
        if (window.history.state?.idx > 0) {
            void navigate(-1);
        } else {
            void navigate(rotas.agenda, { replace: true });
        }
    };

    return (
        <div className="mx-auto min-h-svh max-w-lg px-5 pt-safe pb-safe">
            <button
                type="button"
                aria-label="Voltar"
                onClick={voltar}
                className="mt-2 -ml-3 flex size-11 items-center justify-center rounded-full active:bg-surface"
            >
                <ArrowLeft className="size-5" />
            </button>

            {documento.data ? (
                <article className="pt-4 pb-12">
                    <h1 className="font-display text-3xl leading-tight font-extrabold tracking-tight">
                        {documento.data.titulo}
                    </h1>
                    <p className="mt-2 mb-6 text-sm text-muted">
                        Versão {documento.data.versao}
                        {documento.data.publicado_em &&
                            `, em vigor desde ${new Date(
                                `${documento.data.publicado_em}T12:00:00`,
                            ).toLocaleDateString('pt-BR')}`}
                    </p>
                    <div
                        className="texto-legal"
                        // HTML gerado pela API a partir do Markdown, com HTML cru removido.
                        dangerouslySetInnerHTML={{
                            __html: documento.data.html ?? '',
                        }}
                    />
                </article>
            ) : documento.isError ? (
                <EstadoVazio
                    icone={FileText}
                    titulo="Não deu para abrir"
                    texto="Confira sua internet e tente de novo."
                />
            ) : (
                <div className="flex justify-center py-24">
                    <Girando className="text-muted" />
                </div>
            )}
        </div>
    );
}

export function TermosPage() {
    return <DocumentoLegal tipo="termos_uso" />;
}

export function PrivacidadePage() {
    return <DocumentoLegal tipo="privacidade" />;
}
