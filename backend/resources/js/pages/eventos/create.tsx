import { Head } from '@inertiajs/react';
import EventoController from '@/actions/App/Http/Controllers/EventoController';
import { EventoForm } from '@/components/eventos/evento-form';
import type { EventoFormOptions } from '@/components/eventos/evento-form';
import { PageHeader } from '@/components/page-header';

type Props = EventoFormOptions & {
    localId: number | null;
};

export default function EventosCreate({ localId, ...options }: Props) {
    return (
        <>
            <Head title="Novo evento" />
            <div className="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Novo evento"
                    description="Use “Salvar e cadastrar outro” para lançar a agenda de um local em sequência."
                />
                {/* key: o formulário reinicia com o local escolhido ao cadastrar em sequência */}
                <EventoForm key={localId ?? 0} localId={localId} {...options} />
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
