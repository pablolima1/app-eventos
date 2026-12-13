import { useState } from 'react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import { Botao } from '@/components/botao';
import { Painel } from '@/components/painel';
import { ApiError } from '@/lib/api';
import { useDenunciar } from '@/lib/consultas';
import type { AlvoDenuncia } from '@/lib/consultas';
import { cn, vibrar } from '@/lib/utils';

const MOTIVOS: Record<
    App.Enums.TipoAlvoDenuncia,
    { valor: App.Enums.MotivoDenuncia; rotulo: string }[]
> = {
    user: [
        { valor: 'assedio', rotulo: 'Assédio ou ameaça' },
        { valor: 'perfil_falso', rotulo: 'Perfil falso' },
        { valor: 'menor_de_idade', rotulo: 'Menor de idade' },
        { valor: 'conteudo_improprio', rotulo: 'Conteúdo impróprio' },
        { valor: 'spam', rotulo: 'Spam' },
        { valor: 'outro', rotulo: 'Outro motivo' },
    ],
    evento: [
        { valor: 'conteudo_improprio', rotulo: 'Conteúdo impróprio' },
        { valor: 'spam', rotulo: 'Evento falso ou spam' },
        { valor: 'outro', rotulo: 'Informação errada ou outro motivo' },
    ],
};

type Props = AlvoDenuncia & {
    aberto: boolean;
    onFechar: () => void;
    /** Ex.: "Ana" ou o título do evento. */
    nome: string;
};

/** Denúncia de uma pessoa ou de um evento. Quem foi denunciado não fica sabendo quem denunciou. */
export function PainelDenuncia({ tipo, alvo, nome, aberto, onFechar }: Props) {
    const denunciar = useDenunciar();
    const [motivo, setMotivo] = useState<App.Enums.MotivoDenuncia | null>(null);
    const [descricao, setDescricao] = useState('');
    const erros = denunciar.error instanceof ApiError ? denunciar.error : null;

    const fechar = () => {
        onFechar();
        setMotivo(null);
        setDescricao('');
        denunciar.reset();
    };

    const enviar = (event: FormEvent) => {
        event.preventDefault();

        if (motivo === null) {
            return;
        }

        denunciar.mutate(
            { tipo, alvo, motivo, descricao: descricao.trim() || null },
            {
                onSuccess: (resposta) => {
                    vibrar(15);
                    toast.success(resposta.mensagem, {
                        description:
                            'A moderação vai analisar. Quem você denunciou não fica sabendo que foi você.',
                    });
                    fechar();
                },
                onError: (erro) => {
                    if (!(erro instanceof ApiError) || erro.status !== 422) {
                        toast.error('Não deu para enviar. Tente de novo.');
                    }
                },
            },
        );
    };

    return (
        <Painel aberto={aberto} onFechar={fechar} titulo={`Denunciar ${nome}`}>
            <form onSubmit={enviar} className="space-y-5">
                <fieldset className="space-y-2">
                    <legend className="mb-2 text-sm text-muted">
                        O que está acontecendo?
                    </legend>
                    {MOTIVOS[tipo].map(({ valor, rotulo }) => (
                        <button
                            key={valor}
                            type="button"
                            aria-pressed={motivo === valor}
                            onClick={() => {
                                vibrar(6);
                                setMotivo(valor);
                            }}
                            className={cn(
                                'flex min-h-12 w-full items-center rounded-2xl border px-4 text-left font-medium transition-colors',
                                motivo === valor
                                    ? 'border-primary bg-primary/15 text-primary'
                                    : 'border-border active:bg-surface-2',
                            )}
                        >
                            {rotulo}
                        </button>
                    ))}
                    {erros?.campo('motivo') && (
                        <p className="text-sm text-danger">
                            {erros.campo('motivo')}
                        </p>
                    )}
                </fieldset>

                <div className="space-y-1.5">
                    <label
                        htmlFor="denuncia-descricao"
                        className="text-sm font-semibold"
                    >
                        Conte mais{motivo === 'outro' ? '' : ' (opcional)'}
                    </label>
                    <textarea
                        id="denuncia-descricao"
                        rows={3}
                        maxLength={1000}
                        value={descricao}
                        onChange={(event) => setDescricao(event.target.value)}
                        aria-invalid={
                            erros?.campo('descricao') ? true : undefined
                        }
                        className="block w-full rounded-2xl border border-border bg-background px-4 py-3 text-base placeholder:text-muted/70 focus:border-primary focus:outline-none aria-invalid:border-danger"
                        placeholder="O que aconteceu, quando e onde"
                    />
                    {erros?.campo('descricao') && (
                        <p className="text-sm text-danger">
                            {erros.campo('descricao')}
                        </p>
                    )}
                </div>

                <Botao
                    type="submit"
                    tamanho="lg"
                    className="w-full"
                    disabled={
                        motivo === null ||
                        (motivo === 'outro' && descricao.trim() === '')
                    }
                    carregando={denunciar.isPending}
                >
                    Enviar denúncia
                </Botao>
                <p className="text-center text-xs text-muted">
                    Em caso de perigo, ligue 190.
                </p>
            </form>
        </Painel>
    );
}
