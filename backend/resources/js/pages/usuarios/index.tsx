import { Head, router } from '@inertiajs/react';
import { Search, Users, X } from 'lucide-react';
import { useState } from 'react';
import UsuarioController from '@/actions/App/Http/Controllers/UsuarioController';
import { DataTable } from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { PaginationNav } from '@/components/pagination-nav';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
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
import { useInitials } from '@/hooks/use-initials';
import { formatDate } from '@/lib/formatters';
import type { Paginated, SelectOption } from '@/types';

type Usuario = App.Data.UsuarioResumoData;
type Filtros = App.Data.UsuarioFiltrosData;

type Props = {
    usuarios: Paginated<Usuario>;
    filtros: Filtros;
    statusOptions: SelectOption<App.Enums.StatusUsuario>[];
    papelOptions: SelectOption<App.Enums.PapelUsuario>[];
};

const TODOS = 'todos';

/** Como a pessoa entra: Google (ou Apple), senão o código no e-mail. Contas antigas podem ser só do celular. */
function formasDeEntrar(usuario: Usuario): string[] {
    if (usuario.entrou_com.length > 0) {
        return usuario.entrou_com;
    }

    return [usuario.email ? 'E-mail' : 'Celular'];
}

function Pessoa({ usuario }: { usuario: Usuario }) {
    const iniciais = useInitials();
    const nome = usuario.nome ?? 'Perfil incompleto';

    return (
        <div className="flex min-w-0 items-center gap-3">
            <Avatar className="size-9 shrink-0">
                {usuario.avatar_url && (
                    <AvatarImage src={usuario.avatar_url} alt="" />
                )}
                <AvatarFallback>
                    {usuario.nome ? iniciais(usuario.nome) : '?'}
                </AvatarFallback>
            </Avatar>
            <div className="min-w-0">
                <p
                    className={
                        usuario.nome
                            ? 'truncate font-medium'
                            : 'truncate text-muted-foreground italic'
                    }
                >
                    {nome}
                </p>
                <p className="truncate text-sm text-muted-foreground">
                    {[
                        usuario.email,
                        usuario.instagram && `@${usuario.instagram}`,
                    ]
                        .filter(Boolean)
                        .join(' · ') || 'Sem e-mail'}
                </p>
            </div>
        </div>
    );
}

function Selos({ usuario }: { usuario: Usuario }) {
    return (
        <div className="flex flex-wrap justify-end gap-1">
            {usuario.papel !== 'usuario' && (
                <Badge variant="secondary">{usuario.papel_label}</Badge>
            )}
            {usuario.status === 'ativo' ? (
                <Badge variant="outline">{usuario.status_label}</Badge>
            ) : (
                <Badge variant="destructive">
                    {usuario.status === 'suspenso' && usuario.suspenso_ate
                        ? `Suspenso até ${formatDate(usuario.suspenso_ate)}`
                        : usuario.status_label}
                </Badge>
            )}
        </div>
    );
}

export default function UsuariosIndex({
    usuarios,
    filtros,
    statusOptions,
    papelOptions,
}: Props) {
    const [busca, setBusca] = useState(filtros.busca ?? '');
    const temFiltros = Boolean(
        filtros.busca || filtros.status || filtros.papel,
    );

    /** Recarrega a listagem com os filtros na query string (volta para a página 1). */
    const aplicarFiltros = (mudancas: Partial<Filtros>) => {
        const proximos = { ...filtros, ...mudancas };

        router.get(
            UsuarioController.index.url({
                query: {
                    busca: proximos.busca || undefined,
                    status: proximos.status ?? undefined,
                    papel: proximos.papel ?? undefined,
                    ordenar:
                        proximos.ordenar !== 'created_at'
                            ? proximos.ordenar
                            : undefined,
                    direcao:
                        proximos.direcao !== 'desc'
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

    /** Nome começa de A a Z; data de cadastro começa pela mais recente. */
    const ordenar = (coluna: string) => {
        const ordem = coluna as App.Enums.UsuarioOrdenacao;
        const inicial = ordem === 'name' ? 'asc' : 'desc';

        aplicarFiltros({
            ordenar: ordem,
            direcao:
                filtros.ordenar === ordem
                    ? filtros.direcao === 'asc'
                        ? 'desc'
                        : 'asc'
                    : inicial,
        });
    };

    const colunas: DataTableColumn<Usuario>[] = [
        {
            key: 'nome',
            header: 'Conta',
            sortKey: 'name',
            cell: (usuario) => <Pessoa usuario={usuario} />,
        },
        {
            key: 'entrada',
            header: 'Entra com',
            className: 'hidden md:table-cell',
            cell: (usuario) => formasDeEntrar(usuario).join(', '),
        },
        {
            key: 'cidade',
            header: 'Cidade',
            className: 'hidden lg:table-cell',
            cell: (usuario) => usuario.cidade_nome ?? '—',
        },
        {
            key: 'presencas',
            header: 'Presenças',
            className: 'hidden lg:table-cell tabular-nums',
            cell: (usuario) => usuario.presencas_count,
        },
        {
            key: 'criado_em',
            header: 'Cadastro',
            sortKey: 'created_at',
            className: 'hidden md:table-cell',
            cell: (usuario) => formatDate(usuario.criado_em),
        },
        {
            key: 'selos',
            header: '',
            className: 'text-right',
            cell: (usuario) => <Selos usuario={usuario} />,
        },
    ];

    return (
        <>
            <Head title="Contas" />
            <div className="flex flex-col gap-4 p-4 md:gap-6 md:p-6">
                <PageHeader
                    title="Contas"
                    description={`${usuarios.meta.total} ${usuarios.meta.total === 1 ? 'conta encontrada' : 'contas encontradas'}. Contas excluídas pela própria pessoa não aparecem.`}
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
                            placeholder="Buscar por nome, e-mail ou Instagram"
                            aria-label="Buscar contas"
                            className="pl-9"
                        />
                    </div>
                    <Select
                        value={filtros.status ?? TODOS}
                        onValueChange={(value) =>
                            aplicarFiltros({
                                status:
                                    value === TODOS
                                        ? null
                                        : (value as App.Enums.StatusUsuario),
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
                            <SelectItem value={TODOS}>
                                Todas as situações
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
                        value={filtros.papel ?? TODOS}
                        onValueChange={(value) =>
                            aplicarFiltros({
                                papel:
                                    value === TODOS
                                        ? null
                                        : (value as App.Enums.PapelUsuario),
                            })
                        }
                    >
                        <SelectTrigger
                            className="w-full sm:w-44"
                            aria-label="Filtrar por papel"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={TODOS}>
                                Todos os papéis
                            </SelectItem>
                            {papelOptions.map((option) => (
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
                                    status: null,
                                    papel: null,
                                });
                            }}
                        >
                            <X />
                            Limpar
                        </Button>
                    )}
                </div>

                <DataTable
                    data={usuarios.data}
                    columns={colunas}
                    rowKey={(usuario) => usuario.id}
                    sort={{
                        column: filtros.ordenar,
                        direction: filtros.direcao,
                        onSort: ordenar,
                    }}
                    mobileCard={(usuario) => (
                        <Card className="gap-0 py-0">
                            <CardContent className="space-y-2 p-4">
                                <Pessoa usuario={usuario} />
                                <div className="flex items-center justify-between gap-2">
                                    <p className="text-xs text-muted-foreground">
                                        {[
                                            formasDeEntrar(usuario).join(', '),
                                            usuario.cidade_nome,
                                            `desde ${formatDate(usuario.criado_em)}`,
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </p>
                                    <Selos usuario={usuario} />
                                </div>
                            </CardContent>
                        </Card>
                    )}
                    empty={
                        temFiltros ? (
                            <EmptyState
                                icon={Search}
                                title="Nenhuma conta encontrada"
                                description="Tente outros termos de busca ou limpe os filtros."
                            />
                        ) : (
                            <EmptyState
                                icon={Users}
                                title="Nenhuma conta cadastrada"
                                description="As contas aparecem aqui quando as pessoas entrarem no app."
                            />
                        )
                    }
                />

                <PaginationNav meta={usuarios.meta} itemLabel="contas" />
            </div>
        </>
    );
}

UsuariosIndex.layout = {
    breadcrumbs: [{ title: 'Contas', href: UsuarioController.index() }],
};
