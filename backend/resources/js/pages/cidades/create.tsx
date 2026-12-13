import { Head } from '@inertiajs/react';
import CidadeController from '@/actions/App/Http/Controllers/CidadeController';
import { CidadeForm } from '@/components/cidades/cidade-form';
import { PageHeader } from '@/components/page-header';
import type { SelectOption } from '@/types';

type Props = {
    ufOptions: SelectOption<App.Enums.Uf>[];
};

export default function CidadesCreate({ ufOptions }: Props) {
    return (
        <>
            <Head title="Nova cidade" />
            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Nova cidade"
                    description="Abra o app para uma nova cidade."
                />
                <CidadeForm ufOptions={ufOptions} />
            </div>
        </>
    );
}

CidadesCreate.layout = {
    breadcrumbs: [
        { title: 'Cidades', href: CidadeController.index() },
        { title: 'Nova', href: CidadeController.create() },
    ],
};
