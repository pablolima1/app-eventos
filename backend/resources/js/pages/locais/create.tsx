import { Head } from '@inertiajs/react';
import LocalController from '@/actions/App/Http/Controllers/LocalController';
import { LocalForm } from '@/components/locais/local-form';
import { PageHeader } from '@/components/page-header';
import type { SelectOption } from '@/types';

type Props = {
    cidadeOptions: SelectOption[];
};

export default function LocaisCreate({ cidadeOptions }: Props) {
    return (
        <>
            <Head title="Novo local" />
            <div className="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Novo local"
                    description="Cadastre onde os eventos acontecem."
                />
                <LocalForm cidadeOptions={cidadeOptions} />
            </div>
        </>
    );
}

LocaisCreate.layout = {
    breadcrumbs: [
        { title: 'Locais', href: LocalController.index() },
        { title: 'Novo', href: LocalController.create() },
    ],
};
