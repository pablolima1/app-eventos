import { Head, setLayoutProps } from '@inertiajs/react';
import CidadeController from '@/actions/App/Http/Controllers/CidadeController';
import { CidadeForm } from '@/components/cidades/cidade-form';
import { PageHeader } from '@/components/page-header';
import type { SelectOption } from '@/types';

type Props = {
    cidade: App.Data.CidadePainelData;
    ufOptions: SelectOption<App.Enums.Uf>[];
};

export default function CidadesEdit({ cidade, ufOptions }: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Cidades', href: CidadeController.index() },
            { title: cidade.nome, href: CidadeController.edit(cidade.id) },
        ],
    });

    return (
        <>
            <Head title={`Editar ${cidade.nome}`} />
            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Editar cidade"
                    description={`${cidade.nome} (${cidade.uf}) · endereço no app: ${cidade.slug}`}
                />
                <CidadeForm cidade={cidade} ufOptions={ufOptions} />
            </div>
        </>
    );
}
