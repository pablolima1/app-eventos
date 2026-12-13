import { Head, Link, router } from '@inertiajs/react';
import { Building2, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import CidadeController from '@/actions/App/Http/Controllers/CidadeController';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { DataTable } from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

type Cidade = App.Data.CidadePainelData;

type Props = {
    cidades: Cidade[];
    podeEditar: boolean;
};

export default function CidadesIndex({ cidades, podeEditar }: Props) {
    const [excluindo, setExcluindo] = useState<Cidade | null>(null);
    const [processando, setProcessando] = useState(false);

    const excluir = () => {
        if (!excluindo) {
            return;
        }

        router.visit(CidadeController.destroy(excluindo.id), {
            preserveScroll: true,
            onStart: () => setProcessando(true),
            onFinish: () => setProcessando(false),
            onSuccess: () => setExcluindo(null),
            onError: (errors) => {
                setExcluindo(null);
                toast.error(errors.cidade ?? 'Não foi possível excluir.');
            },
        });
    };

    const situacao = (cidade: Cidade) =>
        cidade.ativa ? (
            <Badge>Ativa</Badge>
        ) : (
            <Badge variant="outline">Desativada</Badge>
        );

    const acoes = (cidade: Cidade) =>
        podeEditar && (
            <div className="flex justify-end gap-1">
                <Button variant="ghost" size="icon" asChild>
                    <Link
                        href={CidadeController.edit(cidade.id)}
                        aria-label={`Editar ${cidade.nome}`}
                    >
                        <Pencil />
                    </Link>
                </Button>
                <Button
                    variant="ghost"
                    size="icon"
                    className="text-destructive hover:text-destructive"
                    onClick={() => setExcluindo(cidade)}
                    aria-label={`Excluir ${cidade.nome}`}
                >
                    <Trash2 />
                </Button>
            </div>
        );

    const colunas: DataTableColumn<Cidade>[] = [
        {
            key: 'nome',
            header: 'Cidade',
            cell: (cidade) => (
                <span className="font-medium">
                    {cidade.nome}{' '}
                    <span className="text-muted-foreground">({cidade.uf})</span>
                </span>
            ),
        },
        { key: 'situacao', header: 'Situação', cell: situacao },
        {
            key: 'raio',
            header: 'Raio',
            className: 'hidden md:table-cell tabular-nums',
            cell: (cidade) => `${cidade.raio_km} km`,
        },
        {
            key: 'locais',
            header: 'Locais',
            className: 'hidden md:table-cell tabular-nums',
            cell: (cidade) => cidade.locais_count ?? 0,
        },
        {
            key: 'eventos',
            header: 'Eventos por vir',
            className: 'hidden md:table-cell tabular-nums',
            cell: (cidade) => cidade.eventos_futuros_count ?? 0,
        },
        { key: 'acoes', header: '', className: 'w-24 text-right', cell: acoes },
    ];

    return (
        <>
            <Head title="Cidades" />
            <div className="flex flex-col gap-4 p-4 md:gap-6 md:p-6">
                <PageHeader
                    title="Cidades"
                    description="Onde o app funciona. Só as ativas aparecem para o público."
                    actions={
                        podeEditar && (
                            <Button asChild>
                                <Link href={CidadeController.create()}>
                                    <Plus />
                                    Nova cidade
                                </Link>
                            </Button>
                        )
                    }
                />

                <DataTable
                    data={cidades}
                    columns={colunas}
                    rowKey={(cidade) => cidade.id}
                    mobileCard={(cidade) => (
                        <Card className="gap-0 py-0">
                            <CardContent className="flex items-start gap-3 p-4">
                                <div className="min-w-0 flex-1 space-y-1">
                                    <p className="flex items-center gap-2 font-medium">
                                        {cidade.nome} ({cidade.uf})
                                        {situacao(cidade)}
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        {cidade.locais_count ?? 0} locais ·{' '}
                                        {cidade.eventos_futuros_count ?? 0}{' '}
                                        eventos por vir
                                    </p>
                                </div>
                                {acoes(cidade)}
                            </CardContent>
                        </Card>
                    )}
                    empty={
                        <EmptyState
                            icon={Building2}
                            title="Nenhuma cidade cadastrada"
                            description="Cadastre a primeira cidade para começar."
                        />
                    }
                />
            </div>

            <ConfirmDialog
                open={excluindo !== null}
                onOpenChange={(open) => !open && setExcluindo(null)}
                title="Excluir cidade?"
                description={
                    excluindo && (
                        <>
                            <strong>{excluindo.nome}</strong> só pode ser
                            excluída se não tiver locais. Se tiver, desative a
                            cidade.
                        </>
                    )
                }
                confirmLabel="Excluir"
                variant="destructive"
                processing={processando}
                onConfirm={excluir}
            />
        </>
    );
}

CidadesIndex.layout = {
    breadcrumbs: [{ title: 'Cidades', href: CidadeController.index() }],
};
