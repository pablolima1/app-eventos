import { Head, Link, router } from '@inertiajs/react';
import { Inbox } from 'lucide-react';
import SugestaoEventoController from '@/actions/App/Http/Controllers/SugestaoEventoController';
import { DataTable } from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { PaginationNav } from '@/components/pagination-nav';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { formatDateTime } from '@/lib/formatters';
import type { Paginated, SelectOption } from '@/types';

type Sugestao = App.Data.SugestaoEventoData;

type Props = {
    sugestoes: Paginated<Sugestao>;
    filtros: App.Data.SugestaoFiltrosData;
    statusOptions: SelectOption<App.Enums.StatusSugestao>[];
};

export function StatusSugestaoBadge({ sugestao }: { sugestao: Sugestao }) {
    const variante: Record<
        App.Enums.StatusSugestao,
        'default' | 'secondary' | 'outline'
    > = {
        pendente: 'default',
        aprovada: 'secondary',
        recusada: 'outline',
    };

    return (
        <Badge variant={variante[sugestao.status]}>
            {sugestao.status_label}
        </Badge>
    );
}

export default function SugestoesIndex({
    sugestoes,
    filtros,
    statusOptions,
}: Props) {
    const trocarStatus = (status: App.Enums.StatusSugestao) =>
        router.get(
            SugestaoEventoController.index.url({
                query: { status: status === 'pendente' ? undefined : status },
            }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );

    const colunas: DataTableColumn<Sugestao>[] = [
        {
            key: 'evento',
            header: 'Evento',
            cell: (sugestao) => (
                <Link
                    href={SugestaoEventoController.show(sugestao.id)}
                    className="block max-w-xs font-medium hover:underline"
                >
                    <span className="block truncate">{sugestao.titulo}</span>
                    <span className="block truncate text-sm font-normal text-muted-foreground">
                        {sugestao.local_nome} · {sugestao.cidade}
                    </span>
                </Link>
            ),
        },
        {
            key: 'quando',
            header: 'Quando',
            cell: (sugestao) => formatDateTime(sugestao.inicia_em),
        },
        {
            key: 'quem',
            header: 'Enviada por',
            className: 'hidden md:table-cell',
            cell: (sugestao) => (
                <div>
                    <p>{sugestao.contato_nome}</p>
                    <p className="text-sm text-muted-foreground">
                        {sugestao.relacao_label}
                    </p>
                </div>
            ),
        },
        {
            key: 'recebida',
            header: 'Recebida em',
            className: 'hidden lg:table-cell',
            cell: (sugestao) => formatDateTime(sugestao.enviada_em),
        },
        {
            key: 'status',
            header: 'Situação',
            className: 'text-right',
            cell: (sugestao) => <StatusSugestaoBadge sugestao={sugestao} />,
        },
    ];

    return (
        <>
            <Head title="Sugestões de eventos" />
            <div className="flex flex-col gap-4 p-4 md:gap-6 md:p-6">
                <PageHeader
                    title="Sugestões de eventos"
                    description="Eventos enviados pelo “Divulgue seu evento” do app. Revise e publique, ou recuse."
                />

                <Select
                    value={filtros.status}
                    onValueChange={(value) =>
                        trocarStatus(value as App.Enums.StatusSugestao)
                    }
                >
                    <SelectTrigger
                        className="w-full sm:w-44"
                        aria-label="Filtrar por situação"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {statusOptions.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <DataTable
                    data={sugestoes.data}
                    columns={colunas}
                    rowKey={(sugestao) => sugestao.id}
                    mobileCard={(sugestao) => (
                        <Link href={SugestaoEventoController.show(sugestao.id)}>
                            <Card className="gap-0 py-0">
                                <CardContent className="space-y-1 p-4">
                                    <div className="flex items-center justify-between gap-2">
                                        <p className="truncate font-medium">
                                            {sugestao.titulo}
                                        </p>
                                        <StatusSugestaoBadge
                                            sugestao={sugestao}
                                        />
                                    </div>
                                    <p className="truncate text-sm">
                                        {sugestao.local_nome} ·{' '}
                                        {sugestao.cidade}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {formatDateTime(sugestao.inicia_em)} ·
                                        enviada por {sugestao.contato_nome}
                                    </p>
                                </CardContent>
                            </Card>
                        </Link>
                    )}
                    empty={
                        <EmptyState
                            icon={Inbox}
                            title={
                                filtros.status === 'pendente'
                                    ? 'Nenhuma sugestão esperando'
                                    : 'Nenhuma sugestão aqui'
                            }
                            description={
                                filtros.status === 'pendente'
                                    ? 'Quando um bar ou alguém do público divulgar um evento pelo app, ele aparece aqui.'
                                    : 'Tente a outra situação.'
                            }
                        />
                    }
                />

                <PaginationNav meta={sugestoes.meta} itemLabel="sugestões" />
            </div>
        </>
    );
}

SugestoesIndex.layout = {
    breadcrumbs: [
        { title: 'Sugestões', href: SugestaoEventoController.index() },
    ],
};
