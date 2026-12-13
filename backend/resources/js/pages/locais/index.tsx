import { Head, Link, router } from '@inertiajs/react';
import {
    BadgeCheck,
    MapPin,
    Pencil,
    Plus,
    Search,
    Trash2,
    X,
} from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import LocalController from '@/actions/App/Http/Controllers/LocalController';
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

type Local = App.Data.LocalData;
type Filtros = App.Data.LocalFiltrosData;

type Props = {
    locais: Paginated<Local>;
    filtros: Filtros;
    cidadeOptions: SelectOption[];
};

const TODAS = 'todas';

export default function LocaisIndex({ locais, filtros, cidadeOptions }: Props) {
    const [busca, setBusca] = useState(filtros.busca ?? '');
    const [excluindo, setExcluindo] = useState<Local | null>(null);
    const [processando, setProcessando] = useState(false);
    const temFiltros = Boolean(filtros.busca || filtros.cidade_id);

    /** Recarrega a listagem com os filtros na query string (volta para a página 1). */
    const aplicarFiltros = (mudancas: Partial<Filtros>) => {
        const proximos = { ...filtros, ...mudancas };

        router.get(
            LocalController.index.url({
                query: {
                    busca: proximos.busca || undefined,
                    cidade_id: proximos.cidade_id ?? undefined,
                    ordenar:
                        proximos.ordenar !== 'nome'
                            ? proximos.ordenar
                            : undefined,
                    direcao:
                        proximos.direcao !== 'asc'
                            ? proximos.direcao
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

    const ordenar = (coluna: string) =>
        aplicarFiltros({
            ordenar: coluna as App.Enums.LocalOrdenacao,
            direcao:
                filtros.ordenar === coluna && filtros.direcao === 'asc'
                    ? 'desc'
                    : 'asc',
        });

    const excluir = () => {
        if (!excluindo) {
            return;
        }

        router.visit(LocalController.destroy(excluindo.id), {
            preserveScroll: true,
            onStart: () => setProcessando(true),
            onFinish: () => setProcessando(false),
            onSuccess: () => setExcluindo(null),
            onError: (errors) => {
                setExcluindo(null);
                toast.error(errors.local ?? 'Não foi possível excluir.');
            },
        });
    };

    const selos = (local: Local) => (
        <div className="flex gap-1">
            {local.verificado && (
                <Badge variant="secondary">
                    <BadgeCheck />
                    Verificado
                </Badge>
            )}
            {local.parceiro && <Badge>Parceiro</Badge>}
        </div>
    );

    const acoes = (local: Local) => (
        <div className="flex justify-end gap-1">
            <Button variant="ghost" size="icon" asChild>
                <Link
                    href={LocalController.edit(local.id)}
                    aria-label={`Editar ${local.nome}`}
                >
                    <Pencil />
                </Link>
            </Button>
            <Button
                variant="ghost"
                size="icon"
                className="text-destructive hover:text-destructive"
                onClick={() => setExcluindo(local)}
                aria-label={`Excluir ${local.nome}`}
            >
                <Trash2 />
            </Button>
        </div>
    );

    const colunas: DataTableColumn<Local>[] = [
        {
            key: 'nome',
            header: 'Nome',
            sortKey: 'nome',
            cell: (local) => (
                <Link
                    href={LocalController.edit(local.id)}
                    className="font-medium hover:underline"
                >
                    {local.nome}
                </Link>
            ),
        },
        { key: 'cidade', header: 'Cidade', cell: (local) => local.cidade_nome },
        {
            key: 'bairro',
            header: 'Bairro',
            className: 'hidden lg:table-cell',
            cell: (local) => local.bairro ?? '—',
        },
        {
            key: 'eventos',
            header: 'Eventos',
            className: 'hidden md:table-cell tabular-nums',
            cell: (local) => local.eventos_count ?? 0,
        },
        { key: 'selos', header: '', cell: selos },
        {
            key: 'acoes',
            header: '',
            className: 'w-24 text-right',
            cell: acoes,
        },
    ];

    return (
        <>
            <Head title="Locais" />
            <div className="flex flex-col gap-4 p-4 md:gap-6 md:p-6">
                <PageHeader
                    title="Locais"
                    description="Bares, casas de show e espaços onde os eventos acontecem."
                    actions={
                        <Button asChild>
                            <Link href={LocalController.create()}>
                                <Plus />
                                Novo local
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
                            placeholder="Buscar por nome, bairro ou Instagram"
                            aria-label="Buscar locais"
                            className="pl-9"
                        />
                    </div>
                    <Select
                        value={
                            filtros.cidade_id
                                ? String(filtros.cidade_id)
                                : TODAS
                        }
                        onValueChange={(value) =>
                            aplicarFiltros({
                                cidade_id:
                                    value === TODAS ? null : Number(value),
                            })
                        }
                    >
                        <SelectTrigger
                            className="w-full sm:w-52"
                            aria-label="Filtrar por cidade"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={TODAS}>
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
                    {temFiltros && (
                        <Button
                            variant="ghost"
                            onClick={() => {
                                setBusca('');
                                aplicarFiltros({
                                    busca: null,
                                    cidade_id: null,
                                });
                            }}
                        >
                            <X />
                            Limpar
                        </Button>
                    )}
                </div>

                <DataTable
                    data={locais.data}
                    columns={colunas}
                    rowKey={(local) => local.id}
                    sort={{
                        column: filtros.ordenar,
                        direction: filtros.direcao,
                        onSort: ordenar,
                    }}
                    mobileCard={(local) => (
                        <Card className="gap-0 py-0">
                            <CardContent className="flex items-start gap-3 p-4">
                                <Link
                                    href={LocalController.edit(local.id)}
                                    className="min-w-0 flex-1 space-y-1"
                                >
                                    <p className="truncate font-medium">
                                        {local.nome}
                                    </p>
                                    <p className="truncate text-sm text-muted-foreground">
                                        {[local.cidade_nome, local.bairro]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </p>
                                    {selos(local)}
                                </Link>
                                {acoes(local)}
                            </CardContent>
                        </Card>
                    )}
                    empty={
                        temFiltros ? (
                            <EmptyState
                                icon={Search}
                                title="Nenhum local encontrado"
                                description="Tente outros termos de busca ou limpe os filtros."
                            />
                        ) : (
                            <EmptyState
                                icon={MapPin}
                                title="Nenhum local cadastrado"
                                description="Cadastre o primeiro local para começar a cadastrar eventos."
                                action={
                                    <Button asChild>
                                        <Link href={LocalController.create()}>
                                            <Plus />
                                            Novo local
                                        </Link>
                                    </Button>
                                }
                            />
                        )
                    }
                />

                <PaginationNav meta={locais.meta} itemLabel="locais" />
            </div>

            <ConfirmDialog
                open={excluindo !== null}
                onOpenChange={(open) => !open && setExcluindo(null)}
                title="Excluir local?"
                description={
                    excluindo && (
                        <>
                            <strong>{excluindo.nome}</strong> deixa de aparecer
                            no app. Locais com eventos publicados por acontecer
                            não podem ser excluídos.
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

LocaisIndex.layout = {
    breadcrumbs: [{ title: 'Locais', href: LocalController.index() }],
};
