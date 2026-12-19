import { Link, useForm } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
import { useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import LocalController from '@/actions/App/Http/Controllers/LocalController';
import { FormField } from '@/components/form-field';
import { CepInput, TelefoneInput } from '@/components/masked-input';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { ImagemUpload } from '@/components/imagem-upload';
import { ExcecoesField } from '@/components/locais/excecoes-field';
import { HorariosField } from '@/components/locais/horarios-field';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { useViaCep } from '@/hooks/use-via-cep';
import {
    formatCoordenadas,
    googleMapsUrl,
    parseCoordenadas,
} from '@/lib/coordenadas';
import type { SelectOption } from '@/types';

/** No formulário, latitude e longitude ficam vazias até o usuário colar as coordenadas. */
type LocalFormData = Omit<App.Data.LocalFormData, 'latitude' | 'longitude'> & {
    latitude: number | null;
    longitude: number | null;
    capa: File | null;
    remover_capa: boolean;
};

type Props = {
    /** Local em edição; ausente no cadastro. */
    local?: App.Data.LocalData;
    /** Foto já salva (edição). */
    capa?: App.Data.ImagemData | null;
    cidadeOptions: SelectOption[];
};

function initialData(
    local: App.Data.LocalData | undefined,
    cidadeOptions: SelectOption[],
): LocalFormData {
    return {
        cidade_id: local?.cidade_id ?? Number(cidadeOptions[0]?.value ?? 0),
        nome: local?.nome ?? '',
        descricao: local?.descricao ?? null,
        cep: local?.cep ?? null,
        logradouro: local?.logradouro ?? null,
        numero: local?.numero ?? null,
        bairro: local?.bairro ?? null,
        latitude: local?.latitude ?? null,
        longitude: local?.longitude ?? null,
        instagram: local?.instagram ?? null,
        telefone: local?.telefone ?? null,
        parceiro: local?.parceiro ?? false,
        verificado: local?.verificado ?? false,
        horarios: local?.horarios ?? [],
        excecoes: local?.excecoes ?? [],
        capa: null,
        remover_capa: false,
    };
}

/**
 * Formulário de cadastro/edição de local (usado por pages/locais/create e edit).
 */
export function LocalForm({ local, capa = null, cidadeOptions }: Props) {
    const form = useForm<LocalFormData>(initialData(local, cidadeOptions));
    const viaCep = useViaCep();
    const numeroRef = useRef<HTMLInputElement>(null);
    const lastCepRef = useRef(local?.cep ?? '');
    const [coordenadasTexto, setCoordenadasTexto] = useState(
        formatCoordenadas(local?.latitude, local?.longitude),
    );
    const coordenadas =
        form.data.latitude !== null && form.data.longitude !== null
            ? { latitude: form.data.latitude, longitude: form.data.longitude }
            : null;
    const erroCoordenadas =
        form.errors.latitude ?? form.errors.longitude ?? undefined;
    const erros: Partial<Record<string, string>> = form.errors;
    const erroHorarios = Object.entries(erros).find(([campo]) =>
        campo.startsWith('horarios'),
    )?.[1];
    const erroExcecoes = Object.entries(erros).find(([campo]) =>
        campo.startsWith('excecoes'),
    )?.[1];

    const handleCoordenadasChange = (texto: string) => {
        setCoordenadasTexto(texto);
        const lidas = parseCoordenadas(texto);

        form.setData((data) => ({
            ...data,
            latitude: lidas?.latitude ?? null,
            longitude: lidas?.longitude ?? null,
        }));
    };

    const handleCepChange = async (cep: string) => {
        form.setData('cep', cep || null);

        if (cep.length !== 8 || cep === lastCepRef.current) {
            return;
        }

        lastCepRef.current = cep;
        const endereco = await viaCep.buscar(cep);

        if (!endereco) {
            return;
        }

        form.setData((data) => ({
            ...data,
            logradouro: endereco.logradouro || data.logradouro,
            bairro: endereco.bairro || data.bairro,
        }));
        numeroRef.current?.focus();
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        // Upload de arquivo só funciona em POST (multipart): na edição, o método vai em _method.
        form.transform((data) => ({
            ...data,
            ...(local ? { _method: 'put' } : {}),
        }));
        form.post(
            local
                ? LocalController.update.url(local.id)
                : LocalController.store.url(),
            {
                forceFormData: true,
                preserveScroll: true,
                onError: () => toast.error('Verifique os campos destacados.'),
            },
        );
    };

    const text = (
        key: 'logradouro' | 'numero' | 'bairro' | 'instagram' | 'descricao',
    ) => ({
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
                    <CardTitle>Dados do local</CardTitle>
                    <CardDescription>
                        Bar, restaurante, casa de shows, praça, clube: onde os
                        eventos acontecem.
                    </CardDescription>
                </CardHeader>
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
                            autoFocus={!local}
                            required
                        />
                    </FormField>

                    <FormField
                        id="cidade_id"
                        label="Cidade"
                        error={form.errors.cidade_id}
                        required
                        className="md:col-span-2"
                    >
                        <Select
                            value={String(form.data.cidade_id)}
                            onValueChange={(value) =>
                                form.setData('cidade_id', Number(value))
                            }
                        >
                            <SelectTrigger id="cidade_id" className="w-full">
                                <SelectValue placeholder="Selecione" />
                            </SelectTrigger>
                            <SelectContent>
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
                    </FormField>

                    <FormField
                        id="instagram"
                        label="Instagram"
                        error={form.errors.instagram}
                        description="Cole o @ ou o link do perfil."
                        className="md:col-span-3"
                    >
                        <Input
                            {...text('instagram')}
                            autoCapitalize="none"
                            placeholder="@nomedobar"
                        />
                    </FormField>

                    <FormField
                        id="telefone"
                        label="Telefone"
                        error={form.errors.telefone}
                        className="md:col-span-3"
                    >
                        <TelefoneInput
                            id="telefone"
                            name="telefone"
                            value={form.data.telefone}
                            onValueChange={(value) =>
                                form.setData('telefone', value || null)
                            }
                            aria-invalid={
                                form.errors.telefone ? true : undefined
                            }
                        />
                    </FormField>

                    <FormField
                        id="descricao"
                        label="Descrição"
                        error={form.errors.descricao}
                        className="md:col-span-6"
                    >
                        <Textarea {...text('descricao')} rows={3} />
                    </FormField>

                    <div className="flex flex-wrap gap-6 md:col-span-6">
                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="parceiro"
                                checked={form.data.parceiro}
                                onCheckedChange={(checked) =>
                                    form.setData('parceiro', checked === true)
                                }
                            />
                            <Label htmlFor="parceiro">
                                Parceiro de lançamento
                            </Label>
                        </div>
                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="verificado"
                                checked={form.data.verificado}
                                onCheckedChange={(checked) =>
                                    form.setData('verificado', checked === true)
                                }
                            />
                            <Label htmlFor="verificado">Verificado</Label>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Horário de funcionamento</CardTitle>
                    <CardDescription>
                        Com horário, o local aparece em &quot;Abertos
                        agora&quot; no app mesmo sem evento. Se fecha depois da
                        meia-noite, coloque no dia em que abre (sexta, das 18:00
                        às 02:00). Deixe vazio para casas que só abrem em dia de
                        evento.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <HorariosField
                        value={form.data.horarios}
                        onChange={(horarios) =>
                            form.setData('horarios', horarios)
                        }
                        error={erroHorarios}
                    />
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Exceções ao horário</CardTitle>
                    <CardDescription>
                        Feriado, evento fechado ou horário diferente num dia:
                        vale no lugar do horário da semana. Quem já confirmou
                        presença num dia que fechou vê o aviso de cancelado no
                        app.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <ExcecoesField
                        value={form.data.excecoes}
                        onChange={(excecoes) =>
                            form.setData('excecoes', excecoes)
                        }
                        error={erroExcecoes}
                    />
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Foto do local</CardTitle>
                    <CardDescription>
                        Fachada ou ambiente. Aparece na página do local e nos
                        eventos que não têm capa própria.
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
                        larguraMinima={null}
                    />
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Localização</CardTitle>
                    <CardDescription>
                        No Google Maps, clique com o botão direito no local e
                        clique nas coordenadas para copiar. Depois cole aqui.
                    </CardDescription>
                </CardHeader>
                <CardContent className="grid gap-4 md:grid-cols-6">
                    <FormField
                        id="coordenadas"
                        label="Coordenadas"
                        error={erroCoordenadas}
                        required
                        description={
                            coordenadas ? undefined : 'Ex.: -19.6181, -44.0431'
                        }
                        className="md:col-span-6"
                    >
                        <div className="flex flex-col gap-2 sm:flex-row">
                            <Input
                                id="coordenadas"
                                name="coordenadas"
                                value={coordenadasTexto}
                                onChange={(event) =>
                                    handleCoordenadasChange(event.target.value)
                                }
                                aria-invalid={
                                    erroCoordenadas ||
                                    (coordenadasTexto !== '' && !coordenadas)
                                        ? true
                                        : undefined
                                }
                                inputMode="decimal"
                                placeholder="-19.6181, -44.0431"
                                className="flex-1"
                            />
                            {coordenadas && (
                                <Button variant="outline" asChild>
                                    <a
                                        href={googleMapsUrl(coordenadas)}
                                        target="_blank"
                                        rel="noreferrer"
                                    >
                                        <ExternalLink />
                                        Conferir no mapa
                                    </a>
                                </Button>
                            )}
                        </div>
                    </FormField>

                    <FormField
                        id="cep"
                        label="CEP"
                        error={form.errors.cep ?? viaCep.error ?? undefined}
                        className="md:col-span-2"
                    >
                        <div className="relative">
                            <CepInput
                                id="cep"
                                name="cep"
                                value={form.data.cep}
                                onValueChange={(value) =>
                                    void handleCepChange(value)
                                }
                                aria-invalid={
                                    form.errors.cep ? true : undefined
                                }
                            />
                            {viaCep.loading && (
                                <Spinner className="absolute top-1/2 right-3 -translate-y-1/2" />
                            )}
                        </div>
                    </FormField>

                    <FormField
                        id="logradouro"
                        label="Logradouro"
                        error={form.errors.logradouro}
                        className="md:col-span-4"
                    >
                        <Input
                            {...text('logradouro')}
                            autoComplete="address-line1"
                        />
                    </FormField>

                    <FormField
                        id="numero"
                        label="Número"
                        error={form.errors.numero}
                        className="md:col-span-2"
                    >
                        <Input {...text('numero')} ref={numeroRef} />
                    </FormField>

                    <FormField
                        id="bairro"
                        label="Bairro"
                        error={form.errors.bairro}
                        className="md:col-span-4"
                    >
                        <Input {...text('bairro')} />
                    </FormField>
                </CardContent>
            </Card>

            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button variant="outline" asChild>
                    <Link href={LocalController.index()}>Cancelar</Link>
                </Button>
                <Button
                    type="submit"
                    disabled={form.processing}
                    data-test="salvar-local"
                >
                    {form.processing && <Spinner />}
                    {local ? 'Salvar alterações' : 'Cadastrar local'}
                </Button>
            </div>
        </form>
    );
}
