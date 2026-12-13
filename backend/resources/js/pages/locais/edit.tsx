import { Head, setLayoutProps } from '@inertiajs/react';
import LocalController from '@/actions/App/Http/Controllers/LocalController';
import { LocalForm } from '@/components/locais/local-form';
import { PageHeader } from '@/components/page-header';
import type { SelectOption } from '@/types';

type Props = {
    local: App.Data.LocalData;
    capa: App.Data.ImagemData | null;
    cidadeOptions: SelectOption[];
};

export default function LocaisEdit({ local, capa, cidadeOptions }: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Locais', href: LocalController.index() },
            { title: local.nome, href: LocalController.edit(local.id) },
        ],
    });

    return (
        <>
            <Head title={`Editar ${local.nome}`} />
            <div className="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Editar local"
                    description={`${local.nome} · ${local.cidade_nome}`}
                />
                <LocalForm
                    local={local}
                    capa={capa}
                    cidadeOptions={cidadeOptions}
                />
            </div>
        </>
    );
}
