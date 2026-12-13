import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import AtracaoController from '@/actions/App/Http/Controllers/AtracaoController';
import { FormField } from '@/components/form-field';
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
import { Spinner } from '@/components/ui/spinner';
import type { SelectOption } from '@/types';

type AtracaoFormData = App.Data.AtracaoFormData;

type Props = {
    /** Atração em edição; ausente no cadastro. */
    atracao?: App.Data.AtracaoData;
    tipoOptions: SelectOption<App.Enums.TipoAtracao>[];
};

/**
 * Formulário de cadastro/edição de atração (usado por pages/atracoes/create e edit).
 */
export function AtracaoForm({ atracao, tipoOptions }: Props) {
    const form = useForm<AtracaoFormData>({
        nome: atracao?.nome ?? '',
        tipo: atracao?.tipo ?? 'banda',
        instagram: atracao?.instagram ?? null,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();

        form.submit(
            atracao
                ? AtracaoController.update(atracao.id)
                : AtracaoController.store(),
            {
                preserveScroll: true,
                onError: () => toast.error('Verifique os campos destacados.'),
            },
        );
    };

    return (
        <form onSubmit={submit} className="space-y-6" noValidate>
            <Card>
                <CardContent className="grid gap-4 md:grid-cols-6">
                    <FormField
                        id="nome"
                        label="Nome"
                        error={form.errors.nome}
                        required
                        className="md:col-span-4"
                    >
                        <Input
                            id="nome"
                            name="nome"
                            value={form.data.nome}
                            onChange={(event) =>
                                form.setData('nome', event.target.value)
                            }
                            aria-invalid={form.errors.nome ? true : undefined}
                            autoFocus={!atracao}
                            required
                        />
                    </FormField>

                    <FormField
                        id="tipo"
                        label="Tipo"
                        error={form.errors.tipo}
                        required
                        className="md:col-span-2"
                    >
                        <Select
                            value={form.data.tipo}
                            onValueChange={(value) =>
                                form.setData(
                                    'tipo',
                                    value as App.Enums.TipoAtracao,
                                )
                            }
                        >
                            <SelectTrigger id="tipo" className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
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
                    </FormField>

                    <FormField
                        id="instagram"
                        label="Instagram"
                        error={form.errors.instagram}
                        description="Cole o @ ou o link do perfil."
                        className="md:col-span-6"
                    >
                        <Input
                            id="instagram"
                            name="instagram"
                            value={form.data.instagram ?? ''}
                            onChange={(event) =>
                                form.setData(
                                    'instagram',
                                    event.target.value || null,
                                )
                            }
                            aria-invalid={
                                form.errors.instagram ? true : undefined
                            }
                            autoCapitalize="none"
                            placeholder="@artista"
                        />
                    </FormField>
                </CardContent>
            </Card>

            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button variant="outline" asChild>
                    <Link href={AtracaoController.index()}>Cancelar</Link>
                </Button>
                <Button
                    type="submit"
                    disabled={form.processing}
                    data-test="salvar-atracao"
                >
                    {form.processing && <Spinner />}
                    {atracao ? 'Salvar alterações' : 'Cadastrar atração'}
                </Button>
            </div>
        </form>
    );
}
