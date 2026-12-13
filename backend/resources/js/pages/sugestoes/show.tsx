import { Head, Link, setLayoutProps, useForm } from '@inertiajs/react';
import { CalendarPlus, ExternalLink, MessageCircle, X } from 'lucide-react';
import EventoController from '@/actions/App/Http/Controllers/EventoController';
import SugestaoEventoController from '@/actions/App/Http/Controllers/SugestaoEventoController';
import { FormField } from '@/components/form-field';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { formatDateTime, formatMoney, formatTelefone } from '@/lib/formatters';
import { StatusSugestaoBadge } from '@/pages/sugestoes/index';

type Sugestao = App.Data.SugestaoEventoData;

function preco(sugestao: Sugestao): string {
    if (sugestao.preco_tipo === 'gratuito') {
        return 'Gratuito';
    }

    if (sugestao.preco_tipo === 'pago' && sugestao.preco_min !== null) {
        return formatMoney(sugestao.preco_min);
    }

    return 'Não informado';
}

function Linha({
    rotulo,
    children,
}: {
    rotulo: string;
    children: React.ReactNode;
}) {
    return (
        <div className="grid gap-0.5 sm:grid-cols-[10rem_1fr] sm:gap-4">
            <dt className="text-sm text-muted-foreground">{rotulo}</dt>
            <dd className="min-w-0 break-words">{children}</dd>
        </div>
    );
}

export default function SugestaoShow({ sugestao }: { sugestao: Sugestao }) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Sugestões', href: SugestaoEventoController.index() },
            {
                title: sugestao.titulo,
                href: SugestaoEventoController.show(sugestao.id),
            },
        ],
    });

    const pendente = sugestao.status === 'pendente';

    return (
        <>
            <Head title={sugestao.titulo} />
            <div className="mx-auto flex w-full max-w-4xl flex-col gap-4 p-4 md:gap-6 md:p-6">
                <PageHeader
                    title={sugestao.titulo}
                    description={`Recebida em ${formatDateTime(sugestao.enviada_em)}`}
                    actions={
                        <div>
                            <StatusSugestaoBadge sugestao={sugestao} />
                        </div>
                    }
                />

                <div className="grid gap-4 lg:grid-cols-3">
                    <Card className="lg:col-span-2">
                        <CardHeader>
                            <CardTitle>Evento enviado</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <dl className="space-y-3">
                                <Linha rotulo="Quando">
                                    {formatDateTime(sugestao.inicia_em)}
                                    {sugestao.termina_em &&
                                        ` até ${formatDateTime(sugestao.termina_em)}`}
                                </Linha>
                                <Linha rotulo="Local">
                                    {sugestao.local_nome} · {sugestao.cidade}
                                </Linha>
                                <Linha rotulo="Entrada">
                                    {preco(sugestao)}
                                </Linha>
                                {sugestao.link && (
                                    <Linha rotulo="Link">
                                        <a
                                            href={sugestao.link}
                                            target="_blank"
                                            rel="noopener noreferrer nofollow"
                                            className="inline-flex items-center gap-1 underline"
                                        >
                                            <span className="truncate">
                                                {sugestao.link}
                                            </span>
                                            <ExternalLink className="size-3.5 shrink-0" />
                                        </a>
                                    </Linha>
                                )}
                                {sugestao.descricao && (
                                    <Linha rotulo="Descrição">
                                        <p className="whitespace-pre-line">
                                            {sugestao.descricao}
                                        </p>
                                    </Linha>
                                )}
                            </dl>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Quem enviou</CardTitle>
                            <CardDescription>
                                {sugestao.relacao_label}
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            <p className="font-medium">
                                {sugestao.contato_nome}
                            </p>
                            <p className="text-sm tabular-nums">
                                {formatTelefone(sugestao.contato_telefone)}
                            </p>
                            <Button
                                variant="outline"
                                className="w-full"
                                asChild
                            >
                                <a
                                    href={`https://wa.me/55${sugestao.contato_telefone}`}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    <MessageCircle />
                                    Conversar no WhatsApp
                                </a>
                            </Button>
                        </CardContent>
                    </Card>
                </div>

                {pendente ? (
                    <Decisao sugestao={sugestao} />
                ) : (
                    <Card>
                        <CardHeader>
                            <CardTitle>
                                {sugestao.status === 'aprovada'
                                    ? 'Aprovada'
                                    : 'Recusada'}
                            </CardTitle>
                            <CardDescription>
                                {sugestao.analisada_por ?? 'Equipe'}
                                {sugestao.analisada_em &&
                                    `, em ${formatDateTime(sugestao.analisada_em)}`}
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            {sugestao.status === 'aprovada' ? (
                                sugestao.evento_id !== null ? (
                                    <Button variant="outline" asChild>
                                        <Link
                                            href={EventoController.edit(
                                                sugestao.evento_id,
                                            )}
                                        >
                                            Abrir o evento
                                        </Link>
                                    </Button>
                                ) : (
                                    <p className="text-sm text-muted-foreground">
                                        O evento criado foi excluído depois.
                                    </p>
                                )
                            ) : (
                                <p className="whitespace-pre-line">
                                    {sugestao.motivo_recusa}
                                </p>
                            )}
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}

function Decisao({ sugestao }: { sugestao: Sugestao }) {
    const form = useForm({ motivo: '' });

    return (
        <div className="grid gap-4 lg:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle>Publicar</CardTitle>
                    <CardDescription>
                        Abre o cadastro de evento já preenchido. Você escolhe o
                        local, coloca a capa e confere tudo antes de salvar.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <Button className="w-full" asChild>
                        <Link
                            href={EventoController.create({
                                query: { sugestao: sugestao.id },
                            })}
                        >
                            <CalendarPlus />
                            Revisar e publicar
                        </Link>
                    </Button>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Recusar</CardTitle>
                    <CardDescription>
                        Evento repetido, falso ou fora da proposta do app. O
                        motivo fica registrado aqui.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            form.submit(
                                SugestaoEventoController.recusar(sugestao.id),
                                { preserveScroll: true },
                            );
                        }}
                        className="space-y-4"
                        noValidate
                    >
                        <FormField
                            id="motivo-recusa"
                            label="Motivo"
                            error={form.errors.motivo}
                            required
                        >
                            <Textarea
                                id="motivo-recusa"
                                rows={2}
                                value={form.data.motivo}
                                onChange={(event) =>
                                    form.setData('motivo', event.target.value)
                                }
                                aria-invalid={
                                    form.errors.motivo ? true : undefined
                                }
                            />
                        </FormField>
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={form.processing}
                            className="w-full"
                        >
                            {form.processing ? <Spinner /> : <X />}
                            Recusar sugestão
                        </Button>
                    </form>
                </CardContent>
            </Card>
        </div>
    );
}
