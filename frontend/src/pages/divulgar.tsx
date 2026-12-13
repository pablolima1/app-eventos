import { ArrowLeft, PartyPopper } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { Link, useNavigate } from 'react-router';
import { toast } from 'sonner';
import { Botao } from '@/components/botao';
import { Campo } from '@/components/campo';
import { Grupo, Opcao } from '@/components/escolha';
import { EstadoVazio } from '@/components/estado-vazio';
import { ApiError } from '@/lib/api';
import { useCidades, useEnviarSugestao, usePerfil } from '@/lib/consultas';
import { diaLocal, mascaraCelular, reaisParaCentavos } from '@/lib/formatters';
import { useCidadeEscolhida } from '@/lib/preferencias';
import { rotas } from '@/lib/rotas';
import { vibrar } from '@/lib/utils';

const RELACOES: { valor: App.Enums.RelacaoSugestao; rotulo: string }[] = [
    { valor: 'local', rotulo: 'Trabalho no local' },
    { valor: 'produtor', rotulo: 'Sou produtor ou artista' },
    { valor: 'publico', rotulo: 'Vou ao evento' },
];

const ENTRADAS: { valor: App.Enums.PrecoTipo; rotulo: string }[] = [
    { valor: 'gratuito', rotulo: 'Gratuita' },
    { valor: 'pago', rotulo: 'Paga' },
    { valor: 'nao_informado', rotulo: 'Não sei' },
];

/** "2027-01-13T15:00", o mínimo do campo de data (agora, no fuso do aparelho). */
function agoraNoCampo(): string {
    const agora = new Date();
    const hora = agora.toTimeString().slice(0, 5);

    return `${diaLocal(agora)}T${hora}`;
}

/**
 * "Divulgue seu evento": qualquer pessoa, com ou sem conta, envia um evento. A equipe confere e publica.
 */
export default function DivulgarPage() {
    const navigate = useNavigate();
    const cidades = useCidades();
    const perfil = usePerfil();
    const [cidadeEscolhida] = useCidadeEscolhida();
    const enviar = useEnviarSugestao();

    const [cidade, setCidade] = useState<string | null>(
        cidadeEscolhida !== 'perto' ? cidadeEscolhida : null,
    );
    const [localNome, setLocalNome] = useState('');
    const [titulo, setTitulo] = useState('');
    const [iniciaEm, setIniciaEm] = useState('');
    const [entrada, setEntrada] = useState<App.Enums.PrecoTipo | null>(null);
    const [valor, setValor] = useState('');
    const [link, setLink] = useState('');
    const [descricao, setDescricao] = useState('');
    const [relacao, setRelacao] = useState<App.Enums.RelacaoSugestao | null>(
        null,
    );
    const [nome, setNome] = useState(perfil.data?.nome ?? '');
    const [telefone, setTelefone] = useState(
        mascaraCelular(perfil.data?.telefone ?? ''),
    );
    const [armadilha, setArmadilha] = useState('');

    const erros = enviar.error instanceof ApiError ? enviar.error : null;
    const centavos = reaisParaCentavos(valor);

    const pronto =
        cidade !== null &&
        localNome.trim() !== '' &&
        titulo.trim() !== '' &&
        iniciaEm !== '' &&
        entrada !== null &&
        (entrada !== 'pago' || centavos !== null) &&
        relacao !== null &&
        nome.trim() !== '' &&
        telefone.replace(/\D/g, '').length >= 10;

    const voltar = () => {
        if (window.history.state?.idx > 0) {
            void navigate(-1);
        } else {
            void navigate(rotas.agenda, { replace: true });
        }
    };

    const submeter = (event: FormEvent) => {
        event.preventDefault();

        if (
            !pronto ||
            cidade === null ||
            entrada === null ||
            relacao === null
        ) {
            return;
        }

        enviar.mutate(
            {
                cidade,
                local_nome: localNome.trim(),
                titulo: titulo.trim(),
                descricao: descricao.trim() || null,
                inicia_em: iniciaEm,
                termina_em: null,
                preco_tipo: entrada,
                preco_min: entrada === 'pago' ? centavos : null,
                link: link.trim() || null,
                relacao,
                contato_nome: nome.trim(),
                contato_telefone: telefone,
                site: armadilha,
            },
            {
                onSuccess: () => {
                    vibrar(15);
                    window.scrollTo({ top: 0 });
                },
                onError: (erro) => {
                    toast.error(
                        erro instanceof ApiError && erro.status === 422
                            ? 'Confira os campos destacados.'
                            : erro instanceof ApiError && erro.status === 429
                              ? 'Muitos envios seguidos. Tente de novo mais tarde.'
                              : 'Não deu para enviar. Tente de novo.',
                    );
                },
            },
        );
    };

    if (enviar.isSuccess) {
        return (
            <div className="mx-auto flex min-h-svh max-w-lg flex-col justify-center px-5 pt-safe pb-safe">
                <EstadoVazio
                    icone={PartyPopper}
                    titulo="Recebemos seu evento!"
                    texto={enviar.data.mensagem}
                >
                    <div className="flex w-full flex-col gap-2">
                        <Botao
                            tamanho="lg"
                            onClick={() => {
                                setTitulo('');
                                setIniciaEm('');
                                setDescricao('');
                                setLink('');
                                enviar.reset();
                            }}
                        >
                            Divulgar outro evento
                        </Botao>
                        <Link
                            to={rotas.agenda}
                            className="flex min-h-11 items-center justify-center text-sm font-medium text-muted"
                        >
                            Voltar para a agenda
                        </Link>
                    </div>
                </EstadoVazio>
            </div>
        );
    }

    return (
        <div className="mx-auto min-h-svh max-w-lg px-5 pt-safe pb-safe">
            <button
                type="button"
                aria-label="Voltar"
                onClick={voltar}
                className="mt-2 -ml-3 flex size-11 items-center justify-center rounded-full active:bg-surface"
            >
                <ArrowLeft className="size-5" />
            </button>

            <header className="pt-2 pb-8">
                <h1 className="font-display text-3xl leading-tight font-extrabold tracking-tight">
                    Divulgue seu evento
                </h1>
                <p className="mt-2 text-muted">
                    É grátis. A equipe confere as informações e publica na
                    agenda, normalmente em até 1 dia útil.
                </p>
            </header>

            <form onSubmit={submeter} className="space-y-7 pb-10" noValidate>
                <Grupo rotulo="Cidade" erro={erros?.campo('cidade')}>
                    <div className="flex flex-wrap gap-2">
                        {(cidades.data ?? []).map((item) => (
                            <Opcao
                                key={item.slug}
                                ativa={cidade === item.slug}
                                onClick={() => setCidade(item.slug)}
                            >
                                {item.nome}
                            </Opcao>
                        ))}
                    </div>
                </Grupo>

                <Campo
                    rotulo="Local"
                    placeholder="Nome do bar, casa de show ou espaço"
                    autoCapitalize="words"
                    maxLength={150}
                    value={localNome}
                    onChange={(event) => setLocalNome(event.target.value)}
                    erro={erros?.campo('local_nome')}
                />

                <Campo
                    rotulo="Nome do evento"
                    placeholder="Ex.: Samba da Sexta com Grupo Tal"
                    maxLength={255}
                    value={titulo}
                    onChange={(event) => setTitulo(event.target.value)}
                    erro={erros?.campo('titulo')}
                />

                <Campo
                    rotulo="Data e horário"
                    type="datetime-local"
                    min={agoraNoCampo()}
                    value={iniciaEm}
                    onChange={(event) => setIniciaEm(event.target.value)}
                    erro={erros?.campo('inicia_em')}
                />

                <Grupo
                    rotulo="Entrada"
                    erro={
                        erros?.campo('preco_tipo') ?? erros?.campo('preco_min')
                    }
                >
                    <div className="flex flex-wrap gap-2">
                        {ENTRADAS.map(({ valor: opcao, rotulo }) => (
                            <Opcao
                                key={opcao}
                                ativa={entrada === opcao}
                                onClick={() => setEntrada(opcao)}
                            >
                                {rotulo}
                            </Opcao>
                        ))}
                    </div>
                </Grupo>

                {entrada === 'pago' && (
                    <Campo
                        rotulo="Valor da entrada (R$)"
                        inputMode="decimal"
                        placeholder="Ex.: 20 ou 25,50"
                        value={valor}
                        onChange={(event) => setValor(event.target.value)}
                        erro={
                            valor !== '' && centavos === null
                                ? 'Use só números, como 20 ou 25,50.'
                                : undefined
                        }
                        dica="Se tiver mais de um valor, coloque o menor."
                    />
                )}

                <Campo
                    rotulo="Link do post ou do ingresso (opcional)"
                    type="url"
                    inputMode="url"
                    autoCapitalize="none"
                    placeholder="https://instagram.com/p/..."
                    value={link}
                    onChange={(event) => setLink(event.target.value)}
                    erro={erros?.campo('link')}
                    dica="O post do Instagram ajuda a equipe a conferir e a pegar o cartaz."
                />

                <div className="space-y-1.5">
                    <label
                        htmlFor="sugestao-descricao"
                        className="text-sm font-semibold"
                    >
                        Mais detalhes (opcional)
                    </label>
                    <textarea
                        id="sugestao-descricao"
                        rows={3}
                        maxLength={3000}
                        value={descricao}
                        onChange={(event) => setDescricao(event.target.value)}
                        placeholder="Atrações, estilo de música, horário de término..."
                        className="block w-full rounded-2xl border border-border bg-surface px-4 py-3 text-base placeholder:text-muted/70 focus:border-primary focus:outline-none"
                    />
                </div>

                <Grupo rotulo="Você é" erro={erros?.campo('relacao')}>
                    <div className="flex flex-wrap gap-2">
                        {RELACOES.map(({ valor: opcao, rotulo }) => (
                            <Opcao
                                key={opcao}
                                ativa={relacao === opcao}
                                onClick={() => setRelacao(opcao)}
                            >
                                {rotulo}
                            </Opcao>
                        ))}
                    </div>
                </Grupo>

                <Campo
                    rotulo="Seu nome"
                    autoComplete="name"
                    autoCapitalize="words"
                    maxLength={120}
                    value={nome}
                    onChange={(event) => setNome(event.target.value)}
                    erro={erros?.campo('contato_nome')}
                />

                <Campo
                    rotulo="Seu WhatsApp"
                    type="tel"
                    inputMode="tel"
                    autoComplete="tel-national"
                    placeholder="(31) 98765-4321"
                    value={telefone}
                    onChange={(event) =>
                        setTelefone(mascaraCelular(event.target.value))
                    }
                    erro={erros?.campo('contato_telefone')}
                    dica="Só para a equipe tirar dúvidas sobre o evento. Não aparece no app."
                />

                {/* Armadilha para robôs: invisível para pessoas e leitores de tela. */}
                <input
                    type="text"
                    name="site"
                    tabIndex={-1}
                    autoComplete="off"
                    aria-hidden="true"
                    value={armadilha}
                    onChange={(event) => setArmadilha(event.target.value)}
                    className="absolute -left-[9999px] size-px opacity-0"
                />

                <Botao
                    type="submit"
                    tamanho="lg"
                    className="w-full"
                    disabled={!pronto}
                    carregando={enviar.isPending}
                >
                    Enviar para a equipe
                </Botao>
                <p className="text-center text-xs text-muted">
                    Ao enviar, você concorda com os{' '}
                    <Link to={rotas.termos} className="underline">
                        termos de uso
                    </Link>{' '}
                    e a{' '}
                    <Link to={rotas.privacidade} className="underline">
                        política de privacidade
                    </Link>
                    .
                </p>
            </form>
        </div>
    );
}
