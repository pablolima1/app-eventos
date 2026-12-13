import { Link, useForm } from '@inertiajs/react';
import { Check } from 'lucide-react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import EventoController from '@/actions/App/Http/Controllers/EventoController';
import SugestaoEventoController from '@/actions/App/Http/Controllers/SugestaoEventoController';
import { AtracoesPicker } from '@/components/eventos/atracoes-picker';
import { FormField } from '@/components/form-field';
import { ImagemUpload } from '@/components/imagem-upload';
import { MoneyInput } from '@/components/money-input';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import type { SelectOption } from '@/types';

type EventoFormData = App.Data.EventoFormData & {
    capa: File | null;
    remover_capa: boolean;
};

export type EventoFormOptions = {
    localOptions: SelectOption[];
    categoriaOptions: SelectOption[];
    atracaoOptions: SelectOption[];
    statusOptions: SelectOption<App.Enums.StatusEvento>[];
    precoTipoOptions: SelectOption<App.Enums.PrecoTipo>[];
    fonteOptions: SelectOption<App.Enums.FonteEvento>[];
};

type Props = EventoFormOptions & {
    /** ID do evento em edição; ausente no cadastro. */
    eventoId?: number;
    /** Valores atuais (edição). */
    formulario?: App.Data.EventoFormData;
    /** Local pré-selecionado no cadastro ("Salvar e cadastrar outro"). */
    localId?: number | null;
    /** Capa já salva (edição). */
    capa?: App.Data.ImagemData | null;
    /** Sugestão do "Divulgue seu evento" que este cadastro aprova. */
    sugestaoId?: number;
};

function initialData(
    formulario: App.Data.EventoFormData | undefined,
    localId: number | null | undefined,
): EventoFormData {
    return {
        capa: null,
        remover_capa: false,
        ...(formulario ?? {
            local_id: localId ?? 0,
            titulo: '',
            descricao: null,
            inicia_em: '',
            termina_em: null,
            preco_tipo: 'nao_informado',
            preco_min: null,
            preco_max: null,
            link_ingresso: null,
            status: 'publicado',
            fonte: 'instagram',
            fonte_url: null,
            categoria_ids: [],
            atracao_ids: [],
        }),
    };
}

/**
 * Formulário de cadastro/edição de evento, pensado para cadastrar a agenda dos locais rapidamente.
 */
export function EventoForm({
    eventoId,
    formulario,
    localId,
    localOptions,
    categoriaOptions,
    atracaoOptions,
    statusOptions,
    precoTipoOptions,
    fonteOptions,
    capa = null,
    sugestaoId,
}: Props) {
    const form = useForm<EventoFormData>(initialData(formulario, localId));
    const editando = eventoId !== undefined;

    const salvar = (continuar: boolean) => {
        // Upload de arquivo só funciona em POST (multipart): na edição, o método vai em _method.
        form.transform((data) => ({
            ...data,
            continuar,
            ...(editando ? { _method: 'put' } : {}),
            ...(sugestaoId !== undefined ? { sugestao_id: sugestaoId } : {}),
        }));
        form.post(
            editando
                ? EventoController.update.url(eventoId)
                : EventoController.store.url(),
            {
                forceFormData: true,
                preserveScroll: true,
                onError: () => toast.error('Verifique os campos destacados.'),
                onSuccess: () => {
                    if (continuar) {
                        form.reset();
                    }
                },
            },
        );
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        salvar(false);
    };

    const alternarCategoria = (id: number) =>
        form.setData(
            'categoria_ids',
            form.data.categoria_ids.includes(id)
                ? form.data.categoria_ids.filter((item) => item !== id)
                : [...form.data.categoria_ids, id],
        );

    const erroLista = (prefixo: 'categoria_ids' | 'atracao_ids') =>
        Object.entries(form.errors).find(([chave]) =>
            chave.startsWith(prefixo),
        )?.[1];

    const optional = (key: 'descricao' | 'link_ingresso' | 'fonte_url') => ({
        id: key,
        name: key,
        value: form.data[key] ?? '',
        onChange: (
            event: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>,
        ) => form.setData(key, event.target.value || null),
        'aria-invalid': form.errors[key] ? true : undefined,
    });

    return (
        <form onSubmit={submit} className="space-y-6" noValidate>
            <Card>
                <CardHeader>
                    <CardTitle>Capa</CardTitle>
                    <CardDescription>
                        O flyer ou uma foto do evento. É a primeira coisa que
                        aparece no app. Sem capa, o app usa a foto do local.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <ImagemUpload
                        atual={capa}
                        arquivo={form.data.capa}
                        removida={form.data.remover_capa}
                        onArquivo={(arquivo) => form.setData('capa', arquivo)}
                        onRemover={(removida) =>
                            form.setData('remover_capa', removida)
                        }
                        error={form.errors.capa}
                    />
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Evento</CardTitle>
                </CardHeader>
                <CardContent className="grid gap-4 md:grid-cols-6">
                    <FormField
                        id="local_id"
                        label="Local"
                        error={form.errors.local_id}
                        required
                        className="md:col-span-6"
                    >
                        <Select
                            value={
                                form.data.local_id
                                    ? String(form.data.local_id)
                                    : ''
                            }
                            onValueChange={(value) =>
                                form.setData('local_id', Number(value))
                            }
                        >
                            <SelectTrigger id="local_id" className="w-full">
                                <SelectValue placeholder="Escolha o local" />
                            </SelectTrigger>
                            <SelectContent>
                                {localOptions.map((option) => (
                                    <SelectItem
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </FormField>

                    <FormField
                        id="titulo"
                        label="Título"
                        error={form.errors.titulo}
                        required
                        className="md:col-span-6"
                    >
                        <Input
                            id="titulo"
                            name="titulo"
                            value={form.data.titulo}
                            onChange={(event) =>
                                form.setData('titulo', event.target.value)
                            }
                            aria-invalid={form.errors.titulo ? true : undefined}
                            autoFocus={!editando}
                            required
                        />
                    </FormField>

                    <FormField
                        id="inicia_em"
                        label="Início"
                        error={form.errors.inicia_em}
                        required
                        className="md:col-span-3"
                    >
                        <Input
                            id="inicia_em"
                            name="inicia_em"
                            type="datetime-local"
                            value={form.data.inicia_em}
                            onChange={(event) =>
                                form.setData('inicia_em', event.target.value)
                            }
                            aria-invalid={
                                form.errors.inicia_em ? true : undefined
                            }
                            required
                        />
                    </FormField>

                    <FormField
                        id="termina_em"
                        label="Término"
                        error={form.errors.termina_em}
                        description="Opcional. Sem término, o app considera 6 horas."
                        className="md:col-span-3"
                    >
                        <Input
                            id="termina_em"
                            name="termina_em"
                            type="datetime-local"
                            value={form.data.termina_em ?? ''}
                            min={form.data.inicia_em || undefined}
                            onChange={(event) =>
                                form.setData(
                                    'termina_em',
                                    event.target.value || null,
                                )
                            }
                            aria-invalid={
                                form.errors.termina_em ? true : undefined
                            }
                        />
                    </FormField>

                    <FormField
                        id="categorias"
                        label="Estilos"
                        error={erroLista('categoria_ids')}
                        className="md:col-span-6"
                    >
                        <div
                            id="categorias"
                            className="flex flex-wrap gap-2"
                            role="group"
                        >
                            {categoriaOptions.map((option) => {
                                const id = Number(option.value);
                                const ativa =
                                    form.data.categoria_ids.includes(id);

                                return (
                                    <Button
                                        key={option.value}
                                        type="button"
                                        size="sm"
                                        variant={ativa ? 'default' : 'outline'}
                                        aria-pressed={ativa}
                                        onClick={() => alternarCategoria(id)}
                                    >
                                        {ativa && <Check />}
                                        {option.label}
                                    </Button>
                                );
                            })}
                        </div>
                    </FormField>

                    <FormField
                        id="descricao"
                        label="Descrição"
                        error={form.errors.descricao}
                        className="md:col-span-6"
                    >
                        <Textarea {...optional('descricao')} rows={4} />
                    </FormField>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Atrações</CardTitle>
                    <CardDescription>Na ordem de apresentação.</CardDescription>
                </CardHeader>
                <CardContent>
                    <FormField
                        id="atracoes"
                        label="Atrações"
                        error={erroLista('atracao_ids')}
                    >
                        <AtracoesPicker
                            id="atracoes"
                            options={atracaoOptions}
                            value={form.data.atracao_ids}
                            onChange={(ids) => form.setData('atracao_ids', ids)}
                        />
                    </FormField>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Entrada</CardTitle>
                </CardHeader>
                <CardContent className="grid gap-4 md:grid-cols-6">
                    <FormField
                        id="preco_tipo"
                        label="Preço"
                        error={form.errors.preco_tipo}
                        required
                        className="md:col-span-2"
                    >
                        <Select
                            value={form.data.preco_tipo}
                            onValueChange={(value) =>
                                form.setData(
                                    'preco_tipo',
                                    value as App.Enums.PrecoTipo,
                                )
                            }
                        >
                            <SelectTrigger id="preco_tipo" className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {precoTipoOptions.map((option) => (
                                    <SelectItem
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </FormField>

                    {form.data.preco_tipo === 'pago' && (
                        <>
                            <FormField
                                id="preco_min"
                                label="A partir de"
                                error={form.errors.preco_min}
                                className="md:col-span-2"
                            >
                                <MoneyInput
                                    id="preco_min"
                                    name="preco_min"
                                    value={form.data.preco_min}
                                    onValueChange={(cents) =>
                                        form.setData('preco_min', cents)
                                    }
                                    aria-invalid={
                                        form.errors.preco_min ? true : undefined
                                    }
                                />
                            </FormField>
                            <FormField
                                id="preco_max"
                                label="Até"
                                error={form.errors.preco_max}
                                className="md:col-span-2"
                            >
                                <MoneyInput
                                    id="preco_max"
                                    name="preco_max"
                                    value={form.data.preco_max}
                                    onValueChange={(cents) =>
                                        form.setData('preco_max', cents)
                                    }
                                    aria-invalid={
                                        form.errors.preco_max ? true : undefined
                                    }
                                />
                            </FormField>
                        </>
                    )}

                    <FormField
                        id="link_ingresso"
                        label="Link do ingresso"
                        error={form.errors.link_ingresso}
                        className="md:col-span-6"
                    >
                        <Input
                            {...optional('link_ingresso')}
                            type="url"
                            inputMode="url"
                            placeholder="https://"
                        />
                    </FormField>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Publicação</CardTitle>
                </CardHeader>
                <CardContent className="grid gap-4 md:grid-cols-6">
                    <FormField
                        id="status"
                        label="Status"
                        error={form.errors.status}
                        required
                        className="md:col-span-2"
                    >
                        <Select
                            value={form.data.status}
                            onValueChange={(value) =>
                                form.setData(
                                    'status',
                                    value as App.Enums.StatusEvento,
                                )
                            }
                        >
                            <SelectTrigger id="status" className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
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
                    </FormField>

                    <FormField
                        id="fonte"
                        label="Fonte"
                        error={form.errors.fonte}
                        required
                        className="md:col-span-2"
                    >
                        <Select
                            value={form.data.fonte}
                            onValueChange={(value) =>
                                form.setData(
                                    'fonte',
                                    value as App.Enums.FonteEvento,
                                )
                            }
                        >
                            <SelectTrigger id="fonte" className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {fonteOptions.map((option) => (
                                    <SelectItem
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </FormField>

                    <FormField
                        id="fonte_url"
                        label="Link da fonte"
                        error={form.errors.fonte_url}
                        description="Ex.: o post do Instagram com a agenda."
                        className="md:col-span-2"
                    >
                        <Input
                            {...optional('fonte_url')}
                            type="url"
                            inputMode="url"
                            placeholder="https://"
                        />
                    </FormField>
                </CardContent>
            </Card>

            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button variant="outline" asChild>
                    <Link
                        href={
                            sugestaoId !== undefined
                                ? SugestaoEventoController.show(sugestaoId)
                                : EventoController.index()
                        }
                    >
                        Cancelar
                    </Link>
                </Button>
                {!editando && sugestaoId === undefined && (
                    <Button
                        type="button"
                        variant="secondary"
                        disabled={form.processing}
                        onClick={() => salvar(true)}
                        data-test="salvar-e-continuar"
                    >
                        Salvar e cadastrar outro
                    </Button>
                )}
                <Button
                    type="submit"
                    disabled={form.processing}
                    data-test="salvar-evento"
                >
                    {form.processing && <Spinner />}
                    {editando ? 'Salvar alterações' : 'Cadastrar evento'}
                </Button>
            </div>
        </form>
    );
}
