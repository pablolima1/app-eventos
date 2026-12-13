import { Head, Link } from '@inertiajs/react';
import {
    CalendarDays,
    Flag,
    HeartHandshake,
    TriangleAlert,
    UserPlus,
} from 'lucide-react';
import { Bar, BarChart, CartesianGrid, XAxis, YAxis } from 'recharts';
import CidadeController from '@/actions/App/Http/Controllers/CidadeController';
import DenunciaController from '@/actions/App/Http/Controllers/DenunciaController';
import EventoController from '@/actions/App/Http/Controllers/EventoController';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { StatCard } from '@/components/stat-card';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { ChartConfig } from '@/components/ui/chart';
import {
    ChartContainer,
    ChartTooltip,
    ChartTooltipContent,
} from '@/components/ui/chart';
import { formatDateTime } from '@/lib/formatters';
import { dashboard } from '@/routes';

type Props = {
    resumo: App.Data.DashboardData;
};

const chartConfig = {
    total: { label: 'Confirmações', color: 'var(--chart-1)' },
} satisfies ChartConfig;

const diaCurto = new Intl.DateTimeFormat('pt-BR', {
    day: '2-digit',
    month: '2-digit',
});
const diaLongo = new Intl.DateTimeFormat('pt-BR', {
    weekday: 'short',
    day: '2-digit',
    month: 'short',
});

/** "2026-12-13" como data local (sem deslocar o dia pelo fuso). */
function dataDoDia(dia: string): Date {
    return new Date(`${dia}T12:00:00`);
}

const numero = (valor: number) => valor.toLocaleString('pt-BR');

export default function Dashboard({ resumo }: Props) {
    const totalNoPeriodo = resumo.confirmacoes_por_dia.reduce(
        (soma, ponto) => soma + ponto.total,
        0,
    );

    return (
        <>
            <Head title="Painel" />
            <div className="flex flex-col gap-4 p-4 md:gap-6 md:p-6">
                <PageHeader
                    title="Painel"
                    description="Como o app está indo nos últimos 7 dias."
                />

                <div className="grid grid-cols-2 gap-3 md:gap-4 lg:grid-cols-4">
                    <StatCard
                        title="Eventos em 7 dias"
                        value={numero(resumo.eventos_proxima_semana)}
                        icon={CalendarDays}
                        description="publicados"
                    />
                    <StatCard
                        title="Confirmações"
                        value={numero(resumo.confirmacoes_semana)}
                        icon={HeartHandshake}
                        trend={resumo.confirmacoes_variacao ?? undefined}
                        description={
                            resumo.confirmacoes_variacao === null
                                ? 'nos últimos 7 dias'
                                : 'vs. 7 dias antes'
                        }
                    />
                    <StatCard
                        title="Novas contas"
                        value={numero(resumo.novas_contas_semana)}
                        icon={UserPlus}
                        trend={resumo.novas_contas_variacao ?? undefined}
                        description={
                            resumo.novas_contas_variacao === null
                                ? 'nos últimos 7 dias'
                                : 'vs. 7 dias antes'
                        }
                    />
                    <Link
                        href={DenunciaController.index()}
                        className="rounded-xl focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <StatCard
                            title="Denúncias"
                            value={numero(resumo.denuncias_pendentes)}
                            icon={Flag}
                            description={
                                resumo.denuncias_pendentes > 0
                                    ? 'pendentes · abrir a fila'
                                    : 'nenhuma pendente'
                            }
                            className="h-full transition-colors hover:bg-muted/50"
                        />
                    </Link>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Confirmações por dia</CardTitle>
                        <CardDescription>
                            Últimos {resumo.confirmacoes_por_dia.length} dias ·{' '}
                            {numero(totalNoPeriodo)} no total
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="px-2 sm:px-6">
                        <ChartContainer
                            config={chartConfig}
                            className="aspect-auto h-56 w-full"
                        >
                            <BarChart
                                data={resumo.confirmacoes_por_dia}
                                margin={{ left: 0, right: 8 }}
                                barCategoryGap={2}
                            >
                                <CartesianGrid vertical={false} />
                                <XAxis
                                    dataKey="dia"
                                    tickLine={false}
                                    axisLine={false}
                                    tickMargin={8}
                                    minTickGap={24}
                                    tickFormatter={(dia: string) =>
                                        diaCurto.format(dataDoDia(dia))
                                    }
                                />
                                <YAxis
                                    width={32}
                                    tickLine={false}
                                    axisLine={false}
                                    allowDecimals={false}
                                />
                                <ChartTooltip
                                    cursor={{
                                        fill: 'var(--muted)',
                                        opacity: 0.5,
                                    }}
                                    content={
                                        <ChartTooltipContent
                                            hideIndicator
                                            labelFormatter={(_, itens) => {
                                                const dia: unknown =
                                                    itens[0]?.payload?.dia;

                                                return typeof dia === 'string'
                                                    ? diaLongo.format(
                                                          dataDoDia(dia),
                                                      )
                                                    : '';
                                            }}
                                        />
                                    }
                                />
                                <Bar
                                    dataKey="total"
                                    fill="var(--color-total)"
                                    radius={[4, 4, 0, 0]}
                                    maxBarSize={24}
                                />
                            </BarChart>
                        </ChartContainer>
                    </CardContent>
                </Card>

                <div className="grid gap-4 lg:grid-cols-5">
                    <Card className="lg:col-span-3">
                        <CardHeader>
                            <CardTitle>Eventos em alta</CardTitle>
                            <CardDescription>
                                Os próximos eventos com mais confirmações
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            {resumo.eventos_em_alta.length === 0 ? (
                                <EmptyState
                                    icon={CalendarDays}
                                    title="Nenhum evento por vir"
                                    description="Publique eventos para movimentar a agenda."
                                />
                            ) : (
                                <ul className="divide-y">
                                    {resumo.eventos_em_alta.map((evento) => (
                                        <li key={evento.id}>
                                            <Link
                                                href={EventoController.edit(
                                                    evento.id,
                                                )}
                                                className="flex items-center justify-between gap-3 py-3 hover:underline"
                                            >
                                                <div className="min-w-0">
                                                    <p className="truncate text-sm font-medium">
                                                        {evento.titulo}
                                                    </p>
                                                    <p className="truncate text-xs text-muted-foreground">
                                                        {formatDateTime(
                                                            evento.inicia_em,
                                                        )}{' '}
                                                        · {evento.local} ·{' '}
                                                        {evento.cidade}
                                                    </p>
                                                </div>
                                                <div className="shrink-0 text-right text-sm tabular-nums">
                                                    <p className="font-medium">
                                                        {numero(
                                                            evento.total_vou,
                                                        )}{' '}
                                                        vão
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        {numero(
                                                            evento.total_talvez,
                                                        )}{' '}
                                                        talvez
                                                    </p>
                                                </div>
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </CardContent>
                    </Card>

                    <Card className="lg:col-span-2">
                        <CardHeader>
                            <CardTitle>Agenda por cidade</CardTitle>
                            <CardDescription>
                                Eventos publicados por vir. Agenda vazia afasta
                                o público.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            {resumo.cidades.length === 0 ? (
                                <EmptyState
                                    title="Nenhuma cidade ativa"
                                    description="Ative uma cidade para o app aparecer para o público."
                                    action={
                                        <Link
                                            href={CidadeController.index()}
                                            className="text-sm font-medium underline"
                                        >
                                            Ver cidades
                                        </Link>
                                    }
                                />
                            ) : (
                                <table className="w-full text-sm">
                                    <thead>
                                        <tr className="text-left text-xs text-muted-foreground">
                                            <th className="pb-2 font-normal">
                                                Cidade
                                            </th>
                                            <th className="pb-2 text-right font-normal">
                                                7 dias
                                            </th>
                                            <th className="pb-2 text-right font-normal">
                                                30 dias
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y">
                                        {resumo.cidades.map((cidade) => (
                                            <tr key={cidade.id}>
                                                <td className="py-2.5">
                                                    <span className="flex flex-wrap items-center gap-2 font-medium">
                                                        {cidade.nome}
                                                        {cidade.eventos_semana ===
                                                            0 && (
                                                            <Badge variant="outline">
                                                                <TriangleAlert className="text-amber-500" />
                                                                Sem eventos na
                                                                semana
                                                            </Badge>
                                                        )}
                                                    </span>
                                                </td>
                                                <td className="py-2.5 text-right tabular-nums">
                                                    {numero(
                                                        cidade.eventos_semana,
                                                    )}
                                                </td>
                                                <td className="py-2.5 text-right tabular-nums">
                                                    {numero(cidade.eventos_mes)}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Painel',
            href: dashboard(),
        },
    ],
};
