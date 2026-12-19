import { Plus, X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type Horario = App.Data.LocalHorarioData;

type Props = {
    value: Horario[];
    onChange: (horarios: Horario[]) => void;
    error?: string;
};

/** Ordem da semana no Brasil (segunda primeiro); o valor segue o PHP: 0 = domingo. */
const DIAS: { valor: number; nome: string }[] = [
    { valor: 1, nome: 'Segunda' },
    { valor: 2, nome: 'Terça' },
    { valor: 3, nome: 'Quarta' },
    { valor: 4, nome: 'Quinta' },
    { valor: 5, nome: 'Sexta' },
    { valor: 6, nome: 'Sábado' },
    { valor: 0, nome: 'Domingo' },
];

const PADRAO = { abre: '18:00', fecha: '00:00' };

/**
 * Horário semanal do local: um ou mais intervalos por dia (ex.: almoço e jantar). Dia sem
 * intervalo = fechado.
 */
export function HorariosField({ value, onChange, error }: Props) {
    const atualizar = (indice: number, mudancas: Partial<Horario>) =>
        onChange(
            value.map((horario, i) =>
                i === indice ? { ...horario, ...mudancas } : horario,
            ),
        );

    const adicionar = (dia: number) => {
        const doDia = value.filter((horario) => horario.dia_semana === dia);
        // Sem horário no dia, repete o último dia preenchido: quase sempre é igual.
        const modelo = doDia.at(-1) ?? value.at(-1) ?? null;

        onChange([
            ...value,
            {
                dia_semana: dia,
                abre:
                    doDia.length > 0
                        ? doDia[doDia.length - 1].fecha
                        : (modelo?.abre ?? PADRAO.abre),
                fecha:
                    doDia.length > 0
                        ? PADRAO.fecha
                        : (modelo?.fecha ?? PADRAO.fecha),
            },
        ]);
    };

    return (
        <div className="space-y-3">
            <ul className="divide-y rounded-lg border">
                {DIAS.map((dia) => {
                    const intervalos = value
                        .map((horario, indice) => ({ horario, indice }))
                        .filter(
                            ({ horario }) => horario.dia_semana === dia.valor,
                        );

                    return (
                        <li
                            key={dia.valor}
                            className="flex flex-col gap-2 p-3 sm:flex-row sm:items-start"
                        >
                            <span className="w-24 shrink-0 pt-2 text-sm font-medium">
                                {dia.nome}
                            </span>
                            <div className="flex flex-1 flex-col gap-2">
                                {intervalos.length === 0 && (
                                    <span className="pt-2 text-sm text-muted-foreground">
                                        Fechado
                                    </span>
                                )}
                                {intervalos.map(({ horario, indice }) => (
                                    <div
                                        key={indice}
                                        className="flex items-center gap-2"
                                    >
                                        <Input
                                            type="time"
                                            value={horario.abre}
                                            onChange={(event) =>
                                                atualizar(indice, {
                                                    abre: event.target.value,
                                                })
                                            }
                                            aria-label={`${dia.nome}: abre às`}
                                            className="w-32"
                                        />
                                        <span className="text-sm text-muted-foreground">
                                            às
                                        </span>
                                        <Input
                                            type="time"
                                            value={horario.fecha}
                                            onChange={(event) =>
                                                atualizar(indice, {
                                                    fecha: event.target.value,
                                                })
                                            }
                                            aria-label={`${dia.nome}: fecha às`}
                                            className="w-32"
                                        />
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            onClick={() =>
                                                onChange(
                                                    value.filter(
                                                        (_, i) => i !== indice,
                                                    ),
                                                )
                                            }
                                            aria-label={`Remover horário de ${dia.nome.toLowerCase()}`}
                                        >
                                            <X />
                                        </Button>
                                    </div>
                                ))}
                            </div>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={() => adicionar(dia.valor)}
                                className="self-start"
                            >
                                <Plus />
                                {intervalos.length === 0
                                    ? 'Abre neste dia'
                                    : 'Outro horário'}
                            </Button>
                        </li>
                    );
                })}
            </ul>
            {error && <p className="text-sm text-destructive">{error}</p>}
        </div>
    );
}
