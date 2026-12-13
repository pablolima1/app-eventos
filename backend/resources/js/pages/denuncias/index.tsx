import { Head, Link, router } from '@inertiajs/react';
import { CalendarDays, Flag, ShieldCheck, UserRound } from 'lucide-react';
import DenunciaController from '@/actions/App/Http/Controllers/DenunciaController';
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

type Denuncia = App.Data.DenunciaResumoData;
type Filtros = App.Data.DenunciaFiltrosData;

type Props = {
    denuncias: Paginated<Denuncia>;
    filtros: Filtros;
    situacaoOptions: SelectOption<App.Enums.SituacaoDenuncia>[];
    tipoOptions: SelectOption<App.Enums.TipoAlvoDenuncia>[];
};

const TODOS = 'todos';

export function StatusDenunciaBadge({ denuncia }: { denuncia: Denuncia }) {
    const variante: Record<
        App.Enums.StatusDenuncia,
        'default' | 'secondary' | 'outline'
    > = {
        aberta: 'default',
        em_analise: 'default',
        resolvida: 'secondary',
        descartada: 'outline',
    };

    return (
        <Badge variant={variante[denuncia.status]}>
            {denuncia.status_label}
        </Badge>
    );
}

export function AlvoIcone({
    tipo,
}: {
    tipo: App.Enums.TipoAlvoDenuncia | null;
}) {
    const Icone = tipo === 'evento' ? CalendarDays : UserRound;

    return <Icone className="size-4 shrink-0 text-muted-foreground" />;
}

export default function DenunciasIndex({
    denuncias,
    filtros,
    situacaoOptions,
    tipoOptions,
}: Props) {
    const aplicarFiltros = (mudancas: Partial<Filtros>) => {
        const proximos = { ...filtros, ...mudancas };

        router.get(
            DenunciaController.index.url({
                query: {
                    situacao:
                        proximos.situacao === 'pendentes'
                            ? undefined
                            : proximos.situacao,
                    tipo: proximos.tipo ?? undefined,
                },
            }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const colunas: DataTableColumn<Denuncia>[] = [
        {
            key: 'alvo',
            header: 'Denunciado',
            cell: (denuncia) => (
                <Link
                    href={DenunciaController.show(denuncia.id)}
                    className="flex items-center gap-2 font-medium hover:underline"
                >
                    <AlvoIcone tipo={denuncia.tipo} />
                    {denuncia.alvo_nome}
                </Link>
            ),
        },
        {
            key: 'motivo',
            header: 'Motivo',
            cell: (denuncia) => (
                <div className="max-w-xs">
                    <p>{denuncia.motivo_label}</p>
                    {denuncia.descricao && (
                        <p className="truncate text-sm text-muted-foreground">
                            {denuncia.descricao}
                        </p>
                    )}
                </div>
            ),
        },
        {
            key: 'pendentes',
            header: 'Pendentes do alvo',
            className: 'hidden md:table-cell tabular-nums',
            cell: (denuncia) =>
                denuncia.denuncias_pendentes_do_alvo > 1 ? (
                    <Badge variant="destructive">
                        {denuncia.denuncias_pendentes_do_alvo}
                    </Badge>
                ) : (
                    denuncia.denuncias_pendentes_do_alvo
                ),
        },
        {
            key: 'data',
            header: 'Recebida em',
            className: 'hidden lg:table-cell',
            cell: (denuncia) => formatDateTime(denuncia.criada_em),
        },
        {
            key: 'status',
            header: 'Situação',
            className: 'text-right',
            cell: (denuncia) => <StatusDenunciaBadge denuncia={denuncia} />,
        },
    ];

    return (
        <>
            <Head title="Denúncias" />
            <div className="flex flex-col gap-4 p-4 md:gap-6 md:p-6">
                <PageHeader
                    title="Denúncias"
                    description="O que as pessoas denunciaram no app. Decida as mais antigas primeiro."
                />

                <div className="flex flex-col gap-2 sm:flex-row">
                    <Select
                        value={filtros.situacao}
                        onValueChange={(value) =>
                            aplicarFiltros({
                                situacao: value as App.Enums.SituacaoDenuncia,
                            })
                        }
                    >
                        <SelectTrigger
                            className="w-full sm:w-44"
                            aria-label="Filtrar por situação"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {situacaoOptions.map((option) => (
                                <SelectItem
                                    key={option.value}
                                    value={option.value}
                                >
                                    {option.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <Select
                        value={filtros.tipo ?? TODOS}
                        onValueChange={(value) =>
                            aplicarFiltros({
                                tipo:
                                    value === TODOS
                                        ? null
                                        : (value as App.Enums.TipoAlvoDenuncia),
                            })
                        }
                    >
                        <SelectTrigger
                            className="w-full sm:w-44"
                            aria-label="Filtrar por tipo"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={TODOS}>
                                Pessoas e eventos
                            </SelectItem>
                            {tipoOptions.map((option) => (
                                <SelectItem
                                    key={option.value}
                                    value={option.value}
                                >
                                    {option.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>

                <DataTable
                    data={denuncias.data}
                    columns={colunas}
                    rowKey={(denuncia) => denuncia.id}
                    mobileCard={(denuncia) => (
                        <Link href={DenunciaController.show(denuncia.id)}>
                            <Card className="gap-0 py-0">
                                <CardContent className="space-y-1 p-4">
                                    <div className="flex items-center justify-between gap-2">
                                        <p className="flex min-w-0 items-center gap-2 font-medium">
                                            <AlvoIcone tipo={denuncia.tipo} />
                                            <span className="truncate">
                                                {denuncia.alvo_nome}
                                            </span>
                                        </p>
                                        <StatusDenunciaBadge
                                            denuncia={denuncia}
                                        />
                                    </div>
                                    <p className="text-sm">
                                        {denuncia.motivo_label}
                                        {denuncia.denuncias_pendentes_do_alvo >
                                            1 &&
                                            ` · ${denuncia.denuncias_pendentes_do_alvo} pendentes`}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {formatDateTime(denuncia.criada_em)}
                                    </p>
                                </CardContent>
                            </Card>
                        </Link>
                    )}
                    empty={
                        filtros.situacao === 'pendentes' ? (
                            <EmptyState
                                icon={ShieldCheck}
                                title="Nenhuma denúncia pendente"
                                description="Tudo em dia por aqui."
                            />
                        ) : (
                            <EmptyState
                                icon={Flag}
                                title="Nenhuma denúncia encontrada"
                                description="Tente outros filtros."
                            />
                        )
                    }
                />

                <PaginationNav meta={denuncias.meta} itemLabel="denúncias" />
            </div>
        </>
    );
}

DenunciasIndex.layout = {
    breadcrumbs: [{ title: 'Denúncias', href: DenunciaController.index() }],
};
