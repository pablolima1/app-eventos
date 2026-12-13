import { Head, Link, router } from '@inertiajs/react';
import { Mic2, Pencil, Plus, Search, Trash2, X } from 'lucide-react';
import { useState } from 'react';
import AtracaoController from '@/actions/App/Http/Controllers/AtracaoController';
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

type Atracao = App.Data.AtracaoData;
type Filtros = App.Data.AtracaoFiltrosData;

type Props = {
    atracoes: Paginated<Atracao>;
    filtros: Filtros;
    tipoOptions: SelectOption<App.Enums.TipoAtracao>[];
};

const TODOS = 'todos';

export default function AtracoesIndex({
    atracoes,
    filtros,
    tipoOptions,
}: Props) {
    const [busca, setBusca] = useState(filtros.busca ?? '');
    const [excluindo, setExcluindo] = useState<Atracao | null>(null);
    const [processando, setProcessando] = useState(false);
    const temFiltros = Boolean(filtros.busca || filtros.tipo);

    const aplicarFiltros = (mudancas: Partial<Filtros>) => {
        const proximos = { ...filtros, ...mudancas };

        router.get(
            AtracaoController.index.url({
                query: {
                    busca: proximos.busca || undefined,
                    tipo: proximos.tipo ?? undefined,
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

        router.visit(AtracaoController.destroy(excluindo.id), {
            preserveScroll: true,
            onStart: () => setProcessando(true),
            onFinish: () => setProcessando(false),
            onSuccess: () => setExcluindo(null),
        });
    };

    const tipoLabel = (tipo: App.Enums.TipoAtracao) =>
        tipoOptions.find((option) => option.value === tipo)?.label ?? tipo;

    const acoes = (atracao: Atracao) => (
        <div className="flex justify-end gap-1">
            <Button variant="ghost" size="icon" asChild>
                <Link
                    href={AtracaoController.edit(atracao.id)}
                    aria-label={`Editar ${atracao.nome}`}
                >
                    <Pencil />
                </Link>
            </Button>
            <Button
                variant="ghost"
                size="icon"
                className="text-destructive hover:text-destructive"
                onClick={() => setExcluindo(atracao)}
                aria-label={`Excluir ${atracao.nome}`}
            >
                <Trash2 />
            </Button>
        </div>
    );

    const colunas: DataTableColumn<Atracao>[] = [
        {
            key: 'nome',
            header: 'Nome',
            cell: (atracao) => (
                <Link
                    href={AtracaoController.edit(atracao.id)}
                    className="font-medium hover:underline"
                >
                    {atracao.nome}
                </Link>
            ),
        },
        {
            key: 'tipo',
            header: 'Tipo',
            cell: (atracao) => (
                <Badge variant="secondary">{tipoLabel(atracao.tipo)}</Badge>
            ),
        },
        {
            key: 'instagram',
            header: 'Instagram',
            className: 'hidden md:table-cell',
            cell: (atracao) =>
                atracao.instagram ? `@${atracao.instagram}` : '—',
        },
        {
            key: 'eventos',
            header: 'Eventos',
            className: 'hidden md:table-cell tabular-nums',
            cell: (atracao) => atracao.eventos_count ?? 0,
        },
        {
            key: 'acoes',
            header: '',
            className: 'w-24 text-right',
            cell: acoes,
        },
    ];

    return (
        <>
            <Head title="Atrações" />
            <div className="flex flex-col gap-4 p-4 md:gap-6 md:p-6">
                <PageHeader
                    title="Atrações"
                    description="Bandas, DJs e artistas dos eventos."
                    actions={
                        <Button asChild>
                            <Link href={AtracaoController.create()}>
                                <Plus />
                                Nova atração
                            </Link>
                        </Button>
                    }
                />

                <div className="flex flex-col gap-2 sm:flex-row">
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
                            placeholder="Buscar por nome ou Instagram"
                            aria-label="Buscar atrações"
                            className="pl-9"
                        />
                    </div>
                    <Select
                        value={filtros.tipo ?? TODOS}
                        onValueChange={(value) =>
                            aplicarFiltros({
                                tipo:
                                    value === TODOS
                                        ? null
                                        : (value as App.Enums.TipoAtracao),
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
                                Todos os tipos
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
                    {temFiltros && (
                        <Button
                            variant="ghost"
                            onClick={() => {
                                setBusca('');
                                aplicarFiltros({ busca: null, tipo: null });
                            }}
                        >
                            <X />
                            Limpar
                        </Button>
                    )}
                </div>

                <DataTable
                    data={atracoes.data}
                    columns={colunas}
                    rowKey={(atracao) => atracao.id}
                    mobileCard={(atracao) => (
                        <Card className="gap-0 py-0">
                            <CardContent className="flex items-start gap-3 p-4">
                                <Link
                                    href={AtracaoController.edit(atracao.id)}
                                    className="min-w-0 flex-1 space-y-1"
                                >
                                    <p className="truncate font-medium">
                                        {atracao.nome}
                                    </p>
                                    <p className="truncate text-sm text-muted-foreground">
                                        {[
                                            tipoLabel(atracao.tipo),
                                            atracao.instagram &&
                                                `@${atracao.instagram}`,
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </p>
                                </Link>
                                {acoes(atracao)}
                            </CardContent>
                        </Card>
                    )}
                    empty={
                        temFiltros ? (
                            <EmptyState
                                icon={Search}
                                title="Nenhuma atração encontrada"
                                description="Tente outros termos de busca ou limpe os filtros."
                            />
                        ) : (
                            <EmptyState
                                icon={Mic2}
                                title="Nenhuma atração cadastrada"
                                description="Cadastre bandas, DJs e artistas para usar nos eventos."
                                action={
                                    <Button asChild>
                                        <Link href={AtracaoController.create()}>
                                            <Plus />
                                            Nova atração
                                        </Link>
                                    </Button>
                                }
                            />
                        )
                    }
                />

                <PaginationNav meta={atracoes.meta} itemLabel="atrações" />
            </div>

            <ConfirmDialog
                open={excluindo !== null}
                onOpenChange={(open) => !open && setExcluindo(null)}
                title="Excluir atração?"
                description={
                    excluindo && (
                        <>
                            <strong>{excluindo.nome}</strong> deixa de aparecer
                            nos eventos.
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

AtracoesIndex.layout = {
    breadcrumbs: [{ title: 'Atrações', href: AtracaoController.index() }],
};
