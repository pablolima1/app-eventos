import { Head, Link, router } from '@inertiajs/react';
import {
    CalendarDays,
    Copy,
    Pencil,
    Plus,
    Search,
    Star,
    Trash2,
    X,
} from 'lucide-react';
import { useState } from 'react';
import EventoController from '@/actions/App/Http/Controllers/EventoController';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { DataTable } from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { PaginationNav } from '@/components/pagination-nav';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useDebouncedCallback } from '@/hooks/use-debounced-callback';
import type { Paginated, SelectOption } from '@/types';

type Evento = App.Data.EventoData;
type Filtros = App.Data.EventoFiltrosData;

type Props = {
    eventos: Paginated<Evento>;
    filtros: Filtros;
    cidadeOptions: SelectOption[];
    statusOptions: SelectOption<App.Enums.StatusEvento>[];
    periodoOptions: SelectOption<App.Enums.EventoPeriodo>[];
};

const TODOS = 'todos';

const dataEvento = new Intl.DateTimeFormat('pt-BR', {
    weekday: 'short',
    day: '2-digit',
    month: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
});

const STATUS_VARIANT: Record<
    App.Enums.StatusEvento,
    'default' | 'secondary' | 'destructive'
> = {
    publicado: 'default',
    rascunho: 'secondary',
    cancelado: 'destructive',
};

export default function EventosIndex({
    eventos,
    filtros,
    cidadeOptions,
    statusOptions,
    periodoOptions,
}: Props) {
    const [busca, setBusca] = useState(filtros.busca ?? '');
    const [excluindo, setExcluindo] = useState<Evento | null>(null);
    const [processando, setProcessando] = useState(false);
    const temFiltros = Boolean(
        filtros.busca || filtros.cidade_id || filtros.status,
    );

    const aplicarFiltros = (mudancas: Partial<Filtros>) => {
        const proximos = { ...filtros, ...mudancas };

        router.get(
            EventoController.index.url({
                query: {
                    busca: proximos.busca || undefined,
                    cidade_id: proximos.cidade_id ?? undefined,
                    status: proximos.status ?? undefined,
                    periodo:
                        proximos.periodo !== 'proximos'
                            ? proximos.periodo
                            : undefined,
                },
            }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const buscarDebounced = useDebouncedCallback((valor: string) =>
        aplicarFiltros({ busca: valor || null }),
    );

    const excluir = () => {
        if (!excluindo) {
            return;
        }

        router.visit(EventoController.destroy(excluindo.id), {
            preserveScroll: true,
            onStart: () => setProcessando(true),
            onFinish: () => setProcessando(false),
            onSuccess: () => setExcluindo(null),
        });
    };

    const statusLabel = (status: App.Enums.StatusEvento) =>
        statusOptions.find((option) => option.value === status)?.label ??
        status;

    const statusBadge = (evento: Evento) => (
        <div className="flex gap-1">
            <Badge variant={STATUS_VARIANT[evento.status]}>
                {statusLabel(evento.status)}
            </Badge>
            {evento.em_destaque && (
                <Badge variant="secondary">
                    <Star />
                    Destaque
                </Badge>
            )}
        </div>
    );

    const presencas = (evento: Evento) =>
        `${evento.total_vou} vão · ${evento.total_talvez} talvez`;

    const acoes = (evento: Evento) => (
        <div className="flex justify-end gap-1">
            <Button variant="ghost" size="icon" asChild>
                <Link
                    href={EventoController.edit(evento.id)}
                    aria-label={`Editar ${evento.titulo}`}
                >
                    <Pencil />
                </Link>
            </Button>
            <Button
                variant="ghost"
                size="icon"
                onClick={() =>
                    router.visit(EventoController.duplicar(evento.id))
                }
                aria-label={`Duplicar ${evento.titulo} para a semana seguinte`}
            >
                <Copy />
            </Button>
            <Button
                variant="ghost"
                size="icon"
                className="text-destructive hover:text-destructive"
                onClick={() => setExcluindo(evento)}
                aria-label={`Excluir ${evento.titulo}`}
            >
                <Trash2 />
            </Button>
        </div>
    );

    const colunas: DataTableColumn<Evento>[] = [
        {
            key: 'data',
            header: 'Quando',
            className: 'whitespace-nowrap tabular-nums',
            cell: (evento) => dataEvento.format(new Date(evento.inicia_em)),
        },
        {
            key: 'titulo',
            header: 'Evento',
            cell: (evento) => (
                <div className="flex flex-col">
                    <Link
                        href={EventoController.edit(evento.id)}
                        className="font-medium hover:underline"
                    >
                        {evento.titulo}
                    </Link>
                    <span className="text-xs text-muted-foreground">
                        {evento.local_nome} · {evento.cidade_nome}
                    </span>
                </div>
            ),
        },
        {
            key: 'presencas',
            header: 'Presenças',
            className: 'hidden lg:table-cell tabular-nums',
            cell: presencas,
        },
        { key: 'status', header: 'Status', cell: statusBadge },
        {
            key: 'acoes',
            header: '',
            className: 'w-32 text-right',
            cell: acoes,
        },
    ];

    return (
        <>
            <Head title="Eventos" />
            <div className="flex flex-col gap-4 p-4 md:gap-6 md:p-6">
                <PageHeader
                    title="Eventos"
                    description="A agenda que aparece no app."
                    actions={
                        <Button asChild>
                            <Link href={EventoController.create()}>
                                <Plus />
                                Novo evento
                            </Link>
                        </Button>
                    }
                />

                <div className="flex flex-col gap-2 lg:flex-row">
                    <div className="relative flex-1">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            type="search"
                            inputMode="search"
                            value={busca}
                            onChange={(event) => {
                                setBusca(event.target.value);
                                buscarDebounced(event.target.value);
                            }}
                            placeholder="Buscar pelo título"
                            aria-label="Buscar eventos"
                            className="pl-9"
                        />
                    </div>
                    <div className="grid grid-cols-2 gap-2 sm:flex">
                        <Select
                            value={filtros.periodo}
                            onValueChange={(value) =>
                                aplicarFiltros({
                                    periodo: value as App.Enums.EventoPeriodo,
                                })
                            }
                        >
                            <SelectTrigger
                                className="w-full sm:w-36"
                                aria-label="Período"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {periodoOptions.map((option) => (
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
                            value={filtros.status ?? TODOS}
                            onValueChange={(value) =>
                                aplicarFiltros({
                                    status:
                                        value === TODOS
                                            ? null
                                            : (value as App.Enums.StatusEvento),
                                })
                            }
                        >
                            <SelectTrigger
                                className="w-full sm:w-40"
                                aria-label="Filtrar por status"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={TODOS}>
                                    Todos os status
                                </SelectItem>
                                {statusOptions.map((option) => (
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
                            value={
                                filtros.cidade_id
                                    ? String(filtros.cidade_id)
                                    : TODOS
                            }
                            onValueChange={(value) =>
                                aplicarFiltros({
                                    cidade_id:
                                        value === TODOS ? null : Number(value),
                                })
                            }
                        >
                            <SelectTrigger
                                className="col-span-2 w-full sm:w-48"
                                aria-label="Filtrar por cidade"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={TODOS}>
                                    Todas as cidades
                                </SelectItem>
                                {cidadeOptions.map((option) => (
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
                    {temFiltros && (
                        <Button
                            variant="ghost"
                            onClick={() => {
                                setBusca('');
                                aplicarFiltros({
                                    busca: null,
                                    cidade_id: null,
                                    status: null,
                                });
                            }}
                        >
                            <X />
                            Limpar
                        </Button>
                    )}
                </div>

                <DataTable
                    data={eventos.data}
                    columns={colunas}
                    rowKey={(evento) => evento.id}
                    mobileCard={(evento) => (
                        <Card className="gap-0 py-0">
                            <CardContent className="flex items-start gap-3 p-4">
                                <Link
                                    href={EventoController.edit(evento.id)}
                                    className="min-w-0 flex-1 space-y-1"
                                >
                                    <p className="text-sm text-muted-foreground tabular-nums">
                                        {dataEvento.format(
                                            new Date(evento.inicia_em),
                                        )}
                                    </p>
                                    <p className="truncate font-medium">
                                        {evento.titulo}
                                    </p>
                                    <p className="truncate text-sm text-muted-foreground">
                                        {evento.local_nome} ·{' '}
                                        {presencas(evento)}
                                    </p>
                                    {statusBadge(evento)}
                                </Link>
                                {acoes(evento)}
                            </CardContent>
                        </Card>
                    )}
                    empty={
                        temFiltros ? (
                            <EmptyState
                                icon={Search}
                                title="Nenhum evento encontrado"
                                description="Tente outros termos de busca ou limpe os filtros."
                            />
                        ) : (
                            <EmptyState
                                icon={CalendarDays}
                                title="Nenhum evento neste período"
                                description="Cadastre a agenda dos locais para o app não começar vazio."
                                action={
                                    <Button asChild>
                                        <Link href={EventoController.create()}>
                                            <Plus />
                                            Novo evento
                                        </Link>
                                    </Button>
                                }
                            />
                        )
                    }
                />

                <PaginationNav meta={eventos.meta} itemLabel="eventos" />
            </div>

            <ConfirmDialog
                open={excluindo !== null}
                onOpenChange={(open) => !open && setExcluindo(null)}
                title="Excluir evento?"
                description={
                    excluindo && (
                        <>
                            <strong>{excluindo.titulo}</strong> deixa de
                            aparecer no app, junto com as presenças confirmadas.
                            Para avisar o público, prefira mudar o status para
                            “Cancelado”.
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

EventosIndex.layout = {
    breadcrumbs: [{ title: 'Eventos', href: EventoController.index() }],
};
