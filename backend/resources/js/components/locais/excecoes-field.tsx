import { Plus, X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

type Excecao = App.Data.LocalExcecaoData;

type Props = {
    value: Excecao[];
    onChange: (excecoes: Excecao[]) => void;
    error?: string;
};

const FUSO = 'America/Sao_Paulo';

/** "2027-01-15" de hoje no fuso de Brasília (o input de data usa esse formato). */
function hoje(): string {
    return new Intl.DateTimeFormat('en-CA', { timeZone: FUSO }).format(
        new Date(),
    );
}

/** "sábado" para "2027-01-16". */
function diaDaSemana(data: string): string {
    const dia = new Date(`${data}T12:00:00Z`);

    return Number.isNaN(dia.getTime())
        ? ''
        : new Intl.DateTimeFormat('pt-BR', {
              weekday: 'long',
              timeZone: 'UTC',
          }).format(dia);
}

/**
 * Exceções ao horário da semana: num dia, o local fica fechado (feriado, evento fechado) ou abre
 * num horário especial no lugar do da semana. Quem confirmou presença num dia que fechou vê o
 * aviso de cancelado no app.
 */
export function ExcecoesField({ value, onChange, error }: Props) {
    const atualizar = (indice: number, mudancas: Partial<Excecao>) =>
        onChange(
            value.map((excecao, i) =>
                i === indice ? { ...excecao, ...mudancas } : excecao,
            ),
        );

    const adicionar = () =>
        onChange([
            ...value,
            {
                data: hoje(),
                fechado: true,
                abre: null,
                fecha: null,
                motivo: null,
            },
        ]);

    return (
        <div className="space-y-3">
            {value.length > 0 && (
                <ul className="divide-y rounded-lg border">
                    {value.map((excecao, indice) => (
                        <li
                            key={indice}
                            className="flex flex-wrap items-center gap-2 p-3"
                        >
                            <div className="flex items-center gap-2">
                                <Input
                                    type="date"
                                    min={hoje()}
                                    value={excecao.data}
                                    onChange={(event) =>
                                        atualizar(indice, {
                                            data: event.target.value,
                                        })
                                    }
                                    aria-label="Data"
                                    className="w-40"
                                />
                                <span className="w-16 text-sm text-muted-foreground">
                                    {diaDaSemana(excecao.data)}
                                </span>
                            </div>
                            <Select
                                value={excecao.fechado ? 'fechado' : 'especial'}
                                onValueChange={(valor) =>
                                    atualizar(
                                        indice,
                                        valor === 'fechado'
                                            ? {
                                                  fechado: true,
                                                  abre: null,
                                                  fecha: null,
                                              }
                                            : {
                                                  fechado: false,
                                                  abre: excecao.abre ?? '12:00',
                                                  fecha:
                                                      excecao.fecha ?? '18:00',
                                              },
                                    )
                                }
                            >
                                <SelectTrigger
                                    className="w-44"
                                    aria-label="Situação"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="fechado">
                                        Fechado
                                    </SelectItem>
                                    <SelectItem value="especial">
                                        Horário especial
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            {!excecao.fechado && (
                                <div className="flex items-center gap-2">
                                    <Input
                                        type="time"
                                        value={excecao.abre ?? ''}
                                        onChange={(event) =>
                                            atualizar(indice, {
                                                abre: event.target.value,
                                            })
                                        }
                                        aria-label="Abre às"
                                        className="w-32"
                                    />
                                    <span className="text-sm text-muted-foreground">
                                        às
                                    </span>
                                    <Input
                                        type="time"
                                        value={excecao.fecha ?? ''}
                                        onChange={(event) =>
                                            atualizar(indice, {
                                                fecha: event.target.value,
                                            })
                                        }
                                        aria-label="Fecha às"
                                        className="w-32"
                                    />
                                </div>
                            )}
                            <Input
                                value={excecao.motivo ?? ''}
                                onChange={(event) =>
                                    atualizar(indice, {
                                        motivo: event.target.value || null,
                                    })
                                }
                                placeholder="Motivo (ex.: feriado)"
                                maxLength={80}
                                aria-label="Motivo"
                                className="min-w-40 flex-1"
                            />
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                onClick={() =>
                                    onChange(
                                        value.filter((_, i) => i !== indice),
                                    )
                                }
                                aria-label="Remover exceção"
                            >
                                <X />
                            </Button>
                        </li>
                    ))}
                </ul>
            )}
            <Button
                type="button"
                variant="outline"
                size="sm"
                onClick={adicionar}
            >
                <Plus />
                Adicionar exceção
            </Button>
            {error && <p className="text-sm text-destructive">{error}</p>}
        </div>
    );
}
