import { Head, Link, router, setLayoutProps, useForm } from '@inertiajs/react';
import { ArrowLeft, Instagram, RotateCcw } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import DenunciaController from '@/actions/App/Http/Controllers/DenunciaController';
import EventoController from '@/actions/App/Http/Controllers/EventoController';
import LocalController from '@/actions/App/Http/Controllers/LocalController';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { FormField } from '@/components/form-field';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { formatDate, formatDateTime } from '@/lib/formatters';
import { cn } from '@/lib/utils';
import { AlvoIcone, StatusDenunciaBadge } from '@/pages/denuncias/index';
import type { SelectOption } from '@/types';

type Denuncia = App.Data.DenunciaResumoData;
type Alvo = App.Data.AlvoModeracaoData;

type Props = {
    denuncia: Denuncia;
    alvo: Alvo | null;
    outras: Denuncia[];
    historico: App.Data.AcaoModeracaoData[];
    acaoOptions: SelectOption<App.Enums.TipoAcaoModeracao>[];
};

/** Ações que fazem sentido para cada alvo (o servidor confere de novo). */
function acoesPossiveis(alvo: Alvo | null): App.Enums.TipoAcaoModeracao[] {
    if (alvo === null) {
        return [];
    }

    if (alvo.tipo === 'evento') {
        return ['remocao_conteudo'];
    }

    return alvo.equipe
        ? ['advertencia']
        : ['advertencia', 'suspensao', 'banimento', 'remocao_conteudo'];
}

const DESCRICAO_ACAO: Record<App.Enums.TipoAcaoModeracao, string> = {
    advertencia: 'Registra no histórico. A pessoa continua usando o app.',
    suspensao:
        'Bloqueia o acesso pelos dias escolhidos e encerra as sessões. Volta sozinha.',
    banimento: 'Bloqueia o acesso de vez e encerra as sessões.',
    remocao_conteudo: 'Apaga bio, Instagram e foto. O nome fica.',
    reativacao: '',
};

export default function DenunciasShow({
    denuncia,
    alvo,
    outras,
    historico,
    acaoOptions,
}: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Denúncias', href: DenunciaController.index() },
            {
                title: denuncia.alvo_nome,
                href: DenunciaController.show(denuncia.id),
            },
        ],
    });

    const pendente =
        denuncia.status === 'aberta' || denuncia.status === 'em_analise';
    const contaBloqueada =
        alvo?.tipo === 'user' &&
        (alvo.status_usuario === 'suspenso' ||
            alvo.status_usuario === 'banido');

    return (
        <>
            <Head title={`Denúncia: ${denuncia.alvo_nome}`} />
            <div className="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
                <div className="flex items-start gap-2">
                    <Button variant="ghost" size="icon" asChild>
                        <Link
                            href={DenunciaController.index()}
                            aria-label="Voltar para a fila"
                        >
                            <ArrowLeft />
                        </Link>
                    </Button>
                    <PageHeader
                        title={`Denúncia #${denuncia.id}`}
                        description={`Recebida em ${formatDateTime(denuncia.criada_em)}`}
                        actions={<StatusDenunciaBadge denuncia={denuncia} />}
                    />
                </div>

                <div className="grid gap-6 lg:grid-cols-5">
                    <div className="flex flex-col gap-6 lg:col-span-3">
                        <Card>
                            <CardHeader>
                                <CardTitle>{denuncia.motivo_label}</CardTitle>
                                <CardDescription>
                                    Por{' '}
                                    {denuncia.denunciante_nome ??
                                        'conta excluída'}
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <p className="whitespace-pre-line">
                                    {denuncia.descricao ?? (
                                        <span className="text-muted-foreground">
                                            Sem descrição.
                                        </span>
                                    )}
                                </p>
                            </CardContent>
                        </Card>

                        <CartaoAlvo alvo={alvo} />

                        <Card>
                            <CardHeader>
                                <CardTitle>
                                    Outras denúncias sobre este alvo
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                {outras.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        Nenhuma.
                                    </p>
                                ) : (
                                    <ul className="divide-y">
                                        {outras.map((outra) => (
                                            <li key={outra.id}>
                                                <Link
                                                    href={DenunciaController.show(
                                                        outra.id,
                                                    )}
                                                    className="flex items-center justify-between gap-3 py-2 hover:underline"
                                                >
                                                    <span className="min-w-0">
                                                        <span className="block">
                                                            {outra.motivo_label}
                                                        </span>
                                                        <span className="block text-xs text-muted-foreground">
                                                            {formatDateTime(
                                                                outra.criada_em,
                                                            )}
                                                        </span>
                                                    </span>
                                                    <StatusDenunciaBadge
                                                        denuncia={outra}
                                                    />
                                                </Link>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Histórico de moderação</CardTitle>
                            </CardHeader>
                            <CardContent>
                                {historico.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        Nenhuma ação até agora.
                                    </p>
                                ) : (
                                    <ol className="space-y-3">
                                        {historico.map((acao, indice) => (
                                            <li
                                                key={indice}
                                                className="border-l-2 pl-3"
                                            >
                                                <p className="font-medium">
                                                    {acao.acao_label}
                                                </p>
                                                <p className="text-sm">
                                                    {acao.motivo}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    {formatDateTime(
                                                        acao.criada_em,
                                                    )}{' '}
                                                    ·{' '}
                                                    {acao.moderador_nome ??
                                                        'equipe'}
                                                </p>
                                            </li>
                                        ))}
                                    </ol>
                                )}
                            </CardContent>
                        </Card>
                    </div>

                    <div className="flex flex-col gap-6 lg:col-span-2">
                        {pendente ? (
                            <Decisao
                                denuncia={denuncia}
                                alvo={alvo}
                                acaoOptions={acaoOptions}
                            />
                        ) : (
                            <Card>
                                <CardContent className="text-sm text-muted-foreground">
                                    Esta denúncia já foi encerrada (
                                    {denuncia.status_label.toLowerCase()}).
                                </CardContent>
                            </Card>
                        )}

                        {contaBloqueada && (
                            <Reativar denuncia={denuncia} alvo={alvo} />
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}

function CartaoAlvo({ alvo }: { alvo: Alvo | null }) {
    if (alvo === null) {
        return (
            <Card>
                <CardContent className="text-sm text-muted-foreground">
                    O alvo desta denúncia foi excluído.
                </CardContent>
            </Card>
        );
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <AlvoIcone tipo={alvo.tipo} />
                    {alvo.nome}
                </CardTitle>
                <CardDescription>
                    {alvo.tipo === 'evento'
                        ? [alvo.local, formatDateTime(alvo.inicia_em)]
                              .filter(Boolean)
                              .join(' · ')
                        : `No app desde ${formatDate(alvo.desde)}`}
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-3 text-sm">
                <div className="flex flex-wrap gap-2">
                    {alvo.status_usuario_label && (
                        <Badge
                            variant={
                                alvo.status_usuario === 'ativo'
                                    ? 'secondary'
                                    : 'destructive'
                            }
                        >
                            {alvo.status_usuario_label}
                            {alvo.suspenso_ate &&
                                ` até ${formatDateTime(alvo.suspenso_ate)}`}
                        </Badge>
                    )}
                    {alvo.status_evento && (
                        <Badge variant="secondary">
                            {alvo.status_evento === 'publicado'
                                ? 'Publicado'
                                : alvo.status_evento === 'cancelado'
                                  ? 'Cancelado'
                                  : 'Fora da agenda (rascunho)'}
                        </Badge>
                    )}
                    {alvo.equipe && <Badge>Equipe</Badge>}
                </div>
                {alvo.bio && (
                    <p className="line-clamp-4 whitespace-pre-line">
                        {alvo.bio}
                    </p>
                )}
                {alvo.instagram && (
                    <a
                        href={`https://instagram.com/${alvo.instagram}`}
                        target="_blank"
                        rel="noreferrer"
                        className="inline-flex items-center gap-1.5 text-primary hover:underline"
                    >
                        <Instagram className="size-4" />@{alvo.instagram}
                    </a>
                )}
                {alvo.horario_do_local && alvo.local_id !== null ? (
                    <Link
                        href={LocalController.edit(alvo.local_id)}
                        className="block text-primary hover:underline"
                    >
                        Abrir o local no painel (horário e exceções)
                    </Link>
                ) : (
                    alvo.evento_id !== null && (
                        <Link
                            href={EventoController.edit(alvo.evento_id)}
                            className="block text-primary hover:underline"
                        >
                            Abrir o evento no painel
                        </Link>
                    )
                )}
            </CardContent>
        </Card>
    );
}

function Decisao({
    denuncia,
    alvo,
    acaoOptions,
}: {
    denuncia: Denuncia;
    alvo: Alvo | null;
    acaoOptions: SelectOption<App.Enums.TipoAcaoModeracao>[];
}) {
    const possiveis = acoesPossiveis(alvo);
    const [descartando, setDescartando] = useState(false);
    const [processando, setProcessando] = useState(false);
    const form = useForm<App.Data.ModeracaoFormData>({
        acao: null,
        motivo: '',
        dias: 7,
    });

    const rotulo = (valor: App.Enums.TipoAcaoModeracao) =>
        alvo?.tipo === 'evento' && valor === 'remocao_conteudo'
            ? 'Tirar da agenda'
            : (acaoOptions.find((option) => option.value === valor)?.label ??
              valor);

    const opcoes: {
        valor: App.Enums.TipoAcaoModeracao | null;
        rotulo: string;
        descricao: string;
    }[] = [
        {
            valor: null,
            rotulo: 'Sem ação',
            descricao:
                'Procede, mas não precisa de punição (ou já foi corrigido).',
        },
        ...possiveis.map((valor) => ({
            valor,
            rotulo: rotulo(valor),
            descricao:
                alvo?.tipo === 'evento'
                    ? 'O evento volta a rascunho e sai da agenda do app.'
                    : DESCRICAO_ACAO[valor],
        })),
    ];

    const resolver = (event: FormEvent) => {
        event.preventDefault();

        form.submit(DenunciaController.resolver(denuncia.id), {
            preserveScroll: true,
            onError: () => toast.error('Verifique os campos destacados.'),
        });
    };

    const descartar = () =>
        router.visit(DenunciaController.descartar(denuncia.id), {
            onStart: () => setProcessando(true),
            onFinish: () => setProcessando(false),
        });

    return (
        <Card>
            <CardHeader>
                <CardTitle>Decisão</CardTitle>
                <CardDescription>
                    Resolver encerra também as outras denúncias pendentes sobre
                    este alvo.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form onSubmit={resolver} className="space-y-5" noValidate>
                    <fieldset className="space-y-2">
                        <legend className="mb-2 text-sm font-medium">
                            Ação
                        </legend>
                        {opcoes.map((opcao) => (
                            <label
                                key={opcao.valor ?? 'nenhuma'}
                                className={cn(
                                    'flex cursor-pointer gap-3 rounded-lg border p-3 transition-colors',
                                    form.data.acao === opcao.valor
                                        ? 'border-primary bg-primary/5'
                                        : 'hover:bg-muted/50',
                                )}
                            >
                                <input
                                    type="radio"
                                    name="acao"
                                    className="mt-1 accent-primary"
                                    checked={form.data.acao === opcao.valor}
                                    onChange={() =>
                                        form.setData('acao', opcao.valor)
                                    }
                                />
                                <span>
                                    <span className="block font-medium">
                                        {opcao.rotulo}
                                    </span>
                                    <span className="block text-sm text-muted-foreground">
                                        {opcao.descricao}
                                    </span>
                                </span>
                            </label>
                        ))}
                        {form.errors.acao && (
                            <p className="text-sm text-destructive">
                                {form.errors.acao}
                            </p>
                        )}
                    </fieldset>

                    {form.data.acao === 'suspensao' && (
                        <FormField
                            id="dias"
                            label="Dias de suspensão"
                            error={form.errors.dias}
                            required
                        >
                            <Input
                                id="dias"
                                type="number"
                                inputMode="numeric"
                                min={1}
                                max={365}
                                value={form.data.dias ?? ''}
                                onChange={(event) =>
                                    form.setData(
                                        'dias',
                                        event.target.value === ''
                                            ? null
                                            : Number(event.target.value),
                                    )
                                }
                                aria-invalid={
                                    form.errors.dias ? true : undefined
                                }
                            />
                        </FormField>
                    )}

                    <FormField
                        id="motivo"
                        label="Justificativa"
                        description="Fica no histórico. É o que a equipe vai consultar se a pessoa contestar."
                        error={form.errors.motivo}
                        required
                    >
                        <Textarea
                            id="motivo"
                            rows={3}
                            value={form.data.motivo}
                            onChange={(event) =>
                                form.setData('motivo', event.target.value)
                            }
                            aria-invalid={form.errors.motivo ? true : undefined}
                        />
                    </FormField>

                    <div className="flex flex-col gap-2 sm:flex-row-reverse">
                        <Button
                            type="submit"
                            disabled={form.processing}
                            className="sm:flex-1"
                        >
                            {form.processing && <Spinner />}
                            Resolver
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setDescartando(true)}
                        >
                            Descartar denúncia
                        </Button>
                    </div>
                </form>
            </CardContent>

            <ConfirmDialog
                open={descartando}
                onOpenChange={setDescartando}
                title="Descartar esta denúncia?"
                description="Use quando a denúncia não procede. As outras denúncias sobre o mesmo alvo continuam na fila."
                confirmLabel="Descartar"
                processing={processando}
                onConfirm={descartar}
            />
        </Card>
    );
}

function Reativar({ denuncia, alvo }: { denuncia: Denuncia; alvo: Alvo }) {
    const form = useForm({ motivo: '' });

    return (
        <Card>
            <CardHeader>
                <CardTitle>
                    Conta {alvo.status_usuario_label?.toLowerCase()}
                </CardTitle>
                <CardDescription>
                    Reative se a punição foi um engano ou o recurso foi aceito.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.submit(DenunciaController.reativar(denuncia.id), {
                            preserveScroll: true,
                            onSuccess: () => form.reset(),
                        });
                    }}
                    className="space-y-4"
                    noValidate
                >
                    <FormField
                        id="motivo-reativacao"
                        label="Justificativa"
                        error={form.errors.motivo}
                        required
                    >
                        <Textarea
                            id="motivo-reativacao"
                            rows={2}
                            value={form.data.motivo}
                            onChange={(event) =>
                                form.setData('motivo', event.target.value)
                            }
                            aria-invalid={form.errors.motivo ? true : undefined}
                        />
                    </FormField>
                    <Button
                        type="submit"
                        variant="outline"
                        disabled={form.processing}
                        className="w-full"
                    >
                        {form.processing ? <Spinner /> : <RotateCcw />}
                        Reativar conta
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}
