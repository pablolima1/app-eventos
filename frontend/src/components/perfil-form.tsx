import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { toast } from 'sonner';
import { Botao } from '@/components/botao';
import { Campo } from '@/components/campo';
import { EscolhaVisibilidade } from '@/components/escolha-visibilidade';
import { ApiError } from '@/lib/api';
import { useAtualizarPerfil, useCidades } from '@/lib/consultas';
import { cn, vibrar } from '@/lib/utils';

const GENEROS: { valor: App.Enums.Genero; rotulo: string }[] = [
    { valor: 'mulher', rotulo: 'Mulher' },
    { valor: 'homem', rotulo: 'Homem' },
    { valor: 'nao_binario', rotulo: 'Não binário' },
    { valor: 'prefiro_nao_dizer', rotulo: 'Prefiro não dizer' },
];

type Props = {
    perfil: App.Data.PerfilData;
    /** "completar": só o essencial para confirmar presença. */
    modo: 'completar' | 'editar';
    rotuloBotao: string;
    onSalvo: (perfil: App.Data.PerfilData) => void;
};

/** Data máxima de nascimento para ter 18 anos hoje ("2009-01-13"). */
function limiteDeIdade(): string {
    const hoje = new Date();

    return new Date(hoje.getFullYear() - 18, hoje.getMonth(), hoje.getDate())
        .toISOString()
        .slice(0, 10);
}

export function PerfilForm({ perfil, modo, rotuloBotao, onSalvo }: Props) {
    const cidades = useCidades();
    const salvar = useAtualizarPerfil();
    const [nome, setNome] = useState(perfil.nome);
    const [nascimento, setNascimento] = useState(perfil.data_nascimento ?? '');
    const [genero, setGenero] = useState<App.Enums.Genero | null>(
        perfil.genero,
    );
    const [cidade, setCidade] = useState<string | null>(perfil.cidade);
    const [instagram, setInstagram] = useState(perfil.instagram ?? '');
    const [visibilidade, setVisibilidade] = useState(
        perfil.visibilidade_padrao,
    );
    const erros = salvar.error instanceof ApiError ? salvar.error : null;
    const nascimentoTravado = perfil.data_nascimento !== null;

    const enviar = (event: FormEvent) => {
        event.preventDefault();

        salvar.mutate(
            {
                nome: nome.trim(),
                ...(nascimentoTravado
                    ? {}
                    : { data_nascimento: nascimento || null }),
                genero,
                cidade,
                visibilidade_padrao: visibilidade,
                ...(modo === 'editar'
                    ? { instagram: instagram.trim() || null }
                    : {}),
            },
            {
                onSuccess: (atualizado) => {
                    vibrar(15);
                    onSalvo(atualizado);
                },
                onError: (erro) => {
                    if (!(erro instanceof ApiError) || erro.status !== 422) {
                        toast.error('Não deu para salvar. Tente de novo.');
                    }
                },
            },
        );
    };

    const pronto =
        nome.trim().length >= 2 &&
        (nascimentoTravado || nascimento !== '') &&
        genero !== null;

    return (
        <form onSubmit={enviar} className="space-y-7">
            <Campo
                rotulo="Como você quer ser chamado"
                autoComplete="name"
                autoCapitalize="words"
                placeholder="Seu nome"
                value={nome}
                onChange={(event) => setNome(event.target.value)}
                erro={erros?.campo('nome')}
            />

            {nascimentoTravado ? (
                <div>
                    <p className="text-sm font-semibold">Data de nascimento</p>
                    <p className="mt-1 text-muted">
                        {new Date(
                            `${perfil.data_nascimento}T12:00:00`,
                        ).toLocaleDateString('pt-BR')}
                    </p>
                </div>
            ) : (
                <Campo
                    rotulo="Data de nascimento"
                    type="date"
                    autoComplete="bday"
                    max={limiteDeIdade()}
                    value={nascimento}
                    onChange={(event) => setNascimento(event.target.value)}
                    erro={erros?.campo('data_nascimento')}
                    dica="O app é para maiores de 18. Não dá para mudar depois, e sua idade nunca aparece para ninguém."
                />
            )}

            <Grupo
                rotulo="Gênero"
                erro={erros?.campo('genero')}
                dica="Usado só no perfil do público, sempre em porcentagem."
            >
                <div className="flex flex-wrap gap-2">
                    {GENEROS.map(({ valor, rotulo }) => (
                        <Opcao
                            key={valor}
                            ativa={genero === valor}
                            onClick={() => setGenero(valor)}
                        >
                            {rotulo}
                        </Opcao>
                    ))}
                </div>
            </Grupo>

            <Grupo rotulo="Sua cidade" erro={erros?.campo('cidade')}>
                <div className="flex flex-wrap gap-2">
                    {cidades.data?.map((item) => (
                        <Opcao
                            key={item.slug}
                            ativa={cidade === item.slug}
                            onClick={() =>
                                setCidade(
                                    cidade === item.slug ? null : item.slug,
                                )
                            }
                        >
                            {item.nome}
                        </Opcao>
                    ))}
                </div>
            </Grupo>

            {modo === 'editar' && (
                <Campo
                    rotulo="Instagram"
                    autoCapitalize="none"
                    autoCorrect="off"
                    placeholder="@seuperfil"
                    value={instagram}
                    onChange={(event) => setInstagram(event.target.value)}
                    erro={erros?.campo('instagram')}
                    dica="Aparece para quem pode ver sua presença."
                />
            )}

            <Grupo
                rotulo="Quando confirmar presença, quem pode ver?"
                dica="É o padrão. Dá para mudar em cada evento."
                erro={erros?.campo('visibilidade_padrao')}
            >
                <EscolhaVisibilidade
                    valor={visibilidade}
                    onEscolher={setVisibilidade}
                />
            </Grupo>

            <div className="sticky bottom-0 -mx-5 bg-background/90 px-5 py-4 pb-safe backdrop-blur-xl">
                <Botao
                    type="submit"
                    tamanho="lg"
                    className="w-full"
                    disabled={!pronto}
                    carregando={salvar.isPending}
                >
                    {rotuloBotao}
                </Botao>
            </div>
        </form>
    );
}

function Grupo({
    rotulo,
    dica,
    erro,
    children,
}: {
    rotulo: string;
    dica?: string;
    erro?: string;
    children: ReactNode;
}) {
    return (
        <fieldset className="space-y-2.5">
            <legend className="text-sm font-semibold">{rotulo}</legend>
            {children}
            {(erro || dica) && (
                <p
                    className={cn(
                        'text-sm',
                        erro ? 'text-danger' : 'text-muted',
                    )}
                >
                    {erro ?? dica}
                </p>
            )}
        </fieldset>
    );
}

function Opcao({
    ativa,
    onClick,
    children,
}: {
    ativa: boolean;
    onClick: () => void;
    children: string;
}) {
    return (
        <button
            type="button"
            aria-pressed={ativa}
            onClick={() => {
                vibrar(6);
                onClick();
            }}
            className={cn(
                'min-h-11 rounded-full border px-4 text-sm font-medium transition-colors',
                ativa
                    ? 'border-primary bg-primary/15 text-primary'
                    : 'border-border active:bg-surface',
            )}
        >
            {children}
        </button>
    );
}
