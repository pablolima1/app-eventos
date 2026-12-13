import { Head } from '@inertiajs/react';
import AtracaoController from '@/actions/App/Http/Controllers/AtracaoController';
import { AtracaoForm } from '@/components/atracoes/atracao-form';
import { PageHeader } from '@/components/page-header';
import type { SelectOption } from '@/types';

type Props = {
    tipoOptions: SelectOption<App.Enums.TipoAtracao>[];
};

export default function AtracoesCreate({ tipoOptions }: Props) {
    return (
        <>
            <Head title="Nova atração" />
            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Nova atração"
                    description="Banda, DJ ou artista que se apresenta nos eventos."
                />
                <AtracaoForm tipoOptions={tipoOptions} />
            </div>
        </>
    );
}

AtracoesCreate.layout = {
    breadcrumbs: [
        { title: 'Atrações', href: AtracaoController.index() },
        { title: 'Nova', href: AtracaoController.create() },
    ],
};
