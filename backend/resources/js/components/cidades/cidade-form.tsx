import { Link, useForm } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import CidadeController from '@/actions/App/Http/Controllers/CidadeController';
import { FormField } from '@/components/form-field';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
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
import { Spinner } from '@/components/ui/spinner';
import {
    formatCoordenadas,
    googleMapsUrl,
    parseCoordenadas,
} from '@/lib/coordenadas';
import type { SelectOption } from '@/types';

/** Latitude e longitude ficam vazias até colarem as coordenadas. */
type CidadeFormData = Omit<
    App.Data.CidadeFormData,
    'latitude' | 'longitude'
> & {
    latitude: number | null;
    longitude: number | null;
};

type Props = {
    /** Cidade em edição; ausente no cadastro. */
    cidade?: App.Data.CidadePainelData;
    ufOptions: SelectOption<App.Enums.Uf>[];
};

/**
 * Cadastro/edição de cidade (pages/cidades/create e edit).
 */
export function CidadeForm({ cidade, ufOptions }: Props) {
    const form = useForm<CidadeFormData>({
        nome: cidade?.nome ?? '',
        uf: cidade?.uf ?? 'MG',
        latitude: cidade?.latitude ?? null,
        longitude: cidade?.longitude ?? null,
        raio_km: cidade?.raio_km ?? 25,
        ativa: cidade?.ativa ?? false,
    });
    const [coordenadasTexto, setCoordenadasTexto] = useState(
        formatCoordenadas(cidade?.latitude, cidade?.longitude),
    );
    const coordenadas =
        form.data.latitude !== null && form.data.longitude !== null
            ? { latitude: form.data.latitude, longitude: form.data.longitude }
            : null;
    const erroCoordenadas =
        form.errors.latitude ?? form.errors.longitude ?? undefined;

    const mudarCoordenadas = (texto: string) => {
        setCoordenadasTexto(texto);
        const lidas = parseCoordenadas(texto);

        form.setData((data) => ({
            ...data,
            latitude: lidas?.latitude ?? null,
            longitude: lidas?.longitude ?? null,
        }));
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        form.submit(
            cidade
                ? CidadeController.update(cidade.id)
                : CidadeController.store(),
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
                            value={form.data.nome}
                            onChange={(event) =>
                                form.setData('nome', event.target.value)
                            }
                            aria-invalid={form.errors.nome ? true : undefined}
                            autoFocus={!cidade}
                        />
                    </FormField>

                    <FormField
                        id="uf"
                        label="UF"
                        error={form.errors.uf}
                        required
                        className="md:col-span-2"
                    >
                        <Select
                            value={form.data.uf}
                            onValueChange={(value) =>
                                form.setData('uf', value as App.Enums.Uf)
                            }
                        >
                            <SelectTrigger id="uf" className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {ufOptions.map((option) => (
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
                        id="coordenadas"
                        label="Centro da cidade (coordenadas)"
                        error={erroCoordenadas}
                        required
                        description="No Google Maps, clique com o botão direito no centro da cidade e copie as coordenadas. Ex.: -19.6181, -44.0431"
                        className="md:col-span-4"
                    >
                        <div className="flex flex-col gap-2 sm:flex-row">
                            <Input
                                id="coordenadas"
                                value={coordenadasTexto}
                                onChange={(event) =>
                                    mudarCoordenadas(event.target.value)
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
                                        Conferir
                                    </a>
                                </Button>
                            )}
                        </div>
                    </FormField>

                    <FormField
                        id="raio_km"
                        label="Raio atendido (km)"
                        error={form.errors.raio_km}
                        required
                        description="Até onde a cidade alcança a partir do centro."
                        className="md:col-span-2"
                    >
                        <Input
                            id="raio_km"
                            type="number"
                            inputMode="numeric"
                            min={1}
                            max={200}
                            value={form.data.raio_km}
                            onChange={(event) =>
                                form.setData(
                                    'raio_km',
                                    Number(event.target.value),
                                )
                            }
                            aria-invalid={
                                form.errors.raio_km ? true : undefined
                            }
                        />
                    </FormField>

                    <div className="md:col-span-6">
                        <div className="flex min-h-11 items-center gap-2">
                            <Checkbox
                                id="ativa"
                                checked={form.data.ativa}
                                onCheckedChange={(checked) =>
                                    form.setData('ativa', checked === true)
                                }
                            />
                            <Label htmlFor="ativa">Ativa no app</Label>
                        </div>
                        <p className="text-xs text-muted-foreground">
                            Só cidades ativas aparecem para o público. Deixe
                            desativada enquanto cadastra os primeiros locais e
                            eventos.
                        </p>
                    </div>
                </CardContent>
            </Card>

            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button variant="outline" asChild>
                    <Link href={CidadeController.index()}>Cancelar</Link>
                </Button>
                <Button type="submit" disabled={form.processing}>
                    {form.processing && <Spinner />}
                    {cidade ? 'Salvar' : 'Cadastrar cidade'}
                </Button>
            </div>
        </form>
    );
}
