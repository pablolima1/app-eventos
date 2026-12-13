import { Head, Link } from '@inertiajs/react';
import { Inbox } from 'lucide-react';
import EventoController from '@/actions/App/Http/Controllers/EventoController';
import SugestaoEventoController from '@/actions/App/Http/Controllers/SugestaoEventoController';
import { EventoForm } from '@/components/eventos/evento-form';
import type { EventoFormOptions } from '@/components/eventos/evento-form';
import { PageHeader } from '@/components/page-header';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';

type Props = EventoFormOptions & {
    localId: number | null;
    /** Aprovação de uma sugestão do "Divulgue seu evento": o formulário já vem preenchido. */
    sugestao: App.Data.SugestaoEventoData | null;
    formulario: App.Data.EventoFormData | null;
};

export default function EventosCreate({
    localId,
    sugestao,
    formulario,
    ...options
}: Props) {
    return (
        <>
            <Head title="Novo evento" />
            <div className="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Novo evento"
                    description={
                        sugestao
                            ? 'Confira os dados enviados, escolha o local e complete o que faltar.'
                            : 'Use “Salvar e cadastrar outro” para lançar a agenda de um local em sequência.'
                    }
                />
                {sugestao && (
                    <Alert>
                        <Inbox />
                        <AlertTitle>
                            Sugestão de {sugestao.contato_nome} (
                            {sugestao.relacao_label.toLowerCase()})
                        </AlertTitle>
                        <AlertDescription>
                            <p>
                                Local informado:{' '}
                                <strong>{sugestao.local_nome}</strong>, em{' '}
                                {sugestao.cidade}.
                                {formulario?.local_id
                                    ? ' Já marcamos o local cadastrado com esse nome; confira.'
                                    : ' Nenhum local cadastrado com esse nome: escolha um ou cadastre o local antes.'}
                            </p>
                            <Link
                                href={SugestaoEventoController.show(
                                    sugestao.id,
                                )}
                                className="underline"
                            >
                                Ver a sugestão completa
                            </Link>
                        </AlertDescription>
                    </Alert>
                )}
                {/* key: o formulário reinicia com o local escolhido ao cadastrar em sequência */}
                <EventoForm
                    key={sugestao ? `s${sugestao.id}` : (localId ?? 0)}
                    localId={localId}
                    formulario={formulario ?? undefined}
                    sugestaoId={sugestao?.id}
                    {...options}
                />
            </div>
        </>
    );
}

EventosCreate.layout = {
    breadcrumbs: [
        { title: 'Eventos', href: EventoController.index() },
        { title: 'Novo', href: EventoController.create() },
    ],
};
