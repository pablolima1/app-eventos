import { Head, router, setLayoutProps } from '@inertiajs/react';
import { Copy } from 'lucide-react';
import EventoController from '@/actions/App/Http/Controllers/EventoController';
import { EventoForm } from '@/components/eventos/evento-form';
import type { EventoFormOptions } from '@/components/eventos/evento-form';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/formatters';

type Props = EventoFormOptions & {
    evento: App.Data.EventoData;
    formulario: App.Data.EventoFormData;
    capa: App.Data.ImagemData | null;
};

export default function EventosEdit({
    evento,
    formulario,
    capa,
    ...options
}: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Eventos', href: EventoController.index() },
            { title: evento.titulo, href: EventoController.edit(evento.id) },
        ],
    });

    return (
        <>
            <Head title={`Editar ${evento.titulo}`} />
            <div className="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Editar evento"
                    description={`${evento.local_nome} · ${formatDateTime(evento.inicia_em)} · ${evento.total_vou} vão, ${evento.total_talvez} talvez`}
                    actions={
                        <Button
                            variant="outline"
                            onClick={() =>
                                router.visit(
                                    EventoController.duplicar(evento.id),
                                )
                            }
                        >
                            <Copy />
                            Duplicar para a semana seguinte
                        </Button>
                    }
                />
                <EventoForm
                    key={evento.id}
                    eventoId={evento.id}
                    formulario={formulario}
                    capa={capa}
                    {...options}
                />
            </div>
        </>
    );
}
