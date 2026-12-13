import { Head, setLayoutProps } from '@inertiajs/react';
import AtracaoController from '@/actions/App/Http/Controllers/AtracaoController';
import { AtracaoForm } from '@/components/atracoes/atracao-form';
import { PageHeader } from '@/components/page-header';
import type { SelectOption } from '@/types';

type Props = {
    atracao: App.Data.AtracaoData;
    tipoOptions: SelectOption<App.Enums.TipoAtracao>[];
};

export default function AtracoesEdit({ atracao, tipoOptions }: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Atrações', href: AtracaoController.index() },
            { title: atracao.nome, href: AtracaoController.edit(atracao.id) },
        ],
    });

    return (
        <>
            <Head title={`Editar ${atracao.nome}`} />
            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
                <PageHeader title="Editar atração" description={atracao.nome} />
                <AtracaoForm atracao={atracao} tipoOptions={tipoOptions} />
            </div>
        </>
    );
}
