import { OTPInput } from 'input-otp';
import {
    ArrowLeft,
    CalendarCheck,
    MailCheck,
    MessageCircle,
    Users,
} from 'lucide-react';
import { AnimatePresence, motion } from 'motion/react';
import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import { useNavigate, useSearchParams } from 'react-router';
import { Botao } from '@/components/botao';
import { BotaoGoogle } from '@/components/botao-google';
import { CaixaAceite } from '@/components/caixa-aceite';
import { Campo } from '@/components/campo';
import { ApiError } from '@/lib/api';
import {
    useAceitarTermos,
    useDocumentosLegais,
    useEntrarComEmail,
    useEntrarComGoogle,
    usePedirCodigoPorEmail,
    versoesDos,
} from '@/lib/consultas';
import { destinoSeguro, rotas } from '@/lib/rotas';
import { cn, vibrar } from '@/lib/utils';

const ESPERA_REENVIO = 60;

/** O que a pessoa ganha ao entrar: a hora de mostrar o lado social do app. */
const GANHOS = [
    { icone: CalendarCheck, texto: 'Confirme presença nos rolês' },
    { icone: Users, texto: 'Veja quais amigos vão em cada lugar' },
    { icone: MessageCircle, texto: 'Chame a galera e combine o rolê' },
];
const FORMATO_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

/**
 * Entrar sem senha: com o Google ou com o e-mail + código de 6 dígitos. Volta para a tela de onde
 * veio. O login pelo celular existe na API, mas fica escondido até haver provedor de SMS/WhatsApp.
 */
export default function EntrarPage() {
    const navigate = useNavigate();
    const [params] = useSearchParams();
    const voltar = destinoSeguro(params.get('voltar'));
    const [email, setEmail] = useState('');
    const [etapa, setEtapa] = useState<'email' | 'codigo'>('email');
    const [codigo, setCodigo] = useState('');
    const [espera, setEspera] = useState(0);
    const [aceite, setAceite] = useState(false);
    const [avisoAceite, setAvisoAceite] = useState(false);
    const pedir = usePedirCodigoPorEmail();
    const entrar = useEntrarComEmail();
    const entrarGoogle = useEntrarComGoogle();
    const documentos = useDocumentosLegais();
    const aceitar = useAceitarTermos();
    const emailLimpo = email.trim().toLowerCase();

    useEffect(() => {
        if (espera <= 0) {
            return;
        }

        const timer = window.setTimeout(() => setEspera(espera - 1), 1000);

        return () => window.clearTimeout(timer);
    }, [espera]);

    /** Depois de entrar: aceita os termos (a caixa já foi marcada) e segue para o perfil ou para onde veio. */
    const seguirDepoisDeEntrar = (sessao: App.Data.SessaoData) => {
        vibrar(20);
        const seguir = () =>
            void navigate(
                sessao.usuario.perfil_completo
                    ? voltar
                    : rotas.completarPerfil(voltar),
                { replace: true },
            );

        if (!sessao.usuario.termos_pendentes) {
            seguir();

            return;
        }

        // A caixa marcada antes de entrar vale como aceite das versões em vigor.
        if (!documentos.data) {
            void navigate(rotas.aceitarTermos(voltar), {
                replace: true,
            });

            return;
        }

        aceitar.mutate(versoesDos(documentos.data), {
            onSuccess: seguir,
            onError: () =>
                void navigate(rotas.aceitarTermos(voltar), {
                    replace: true,
                }),
        });
    };

    const enviarCodigo = (event?: FormEvent) => {
        event?.preventDefault();

        pedir.mutate(emailLimpo, {
            onSuccess: () => {
                setEtapa('codigo');
                setCodigo('');
                setEspera(ESPERA_REENVIO);
            },
        });
    };

    const conferir = (valor: string) => {
        entrar.mutate(
            { email: emailLimpo, codigo: valor },
            {
                onSuccess: seguirDepoisDeEntrar,
                onError: () => {
                    vibrar(60);
                    setCodigo('');
                },
            },
        );
    };

    const erroEmail =
        pedir.error instanceof ApiError
            ? (pedir.error.campo('email') ?? pedir.error.message)
            : undefined;
    const erroGoogle =
        entrarGoogle.error instanceof ApiError
            ? (entrarGoogle.error.campo('id_token') ??
              entrarGoogle.error.message)
            : undefined;
    const erroCodigo =
        entrar.error instanceof ApiError
            ? (entrar.error.campo('codigo') ?? entrar.error.message)
            : undefined;

    return (
        <div className="mx-auto flex min-h-svh max-w-lg flex-col px-5 pt-safe pb-safe">
            <button
                type="button"
                aria-label="Voltar"
                onClick={() =>
                    etapa === 'codigo' ? setEtapa('email') : navigate(-1)
                }
                className="mt-2 -ml-3 flex size-11 items-center justify-center rounded-full active:bg-surface"
            >
                <ArrowLeft className="size-5" />
            </button>

            <AnimatePresence mode="wait" initial={false}>
                {etapa === 'email' ? (
                    <motion.form
                        key="email"
                        onSubmit={enviarCodigo}
                        initial={{ x: -24, opacity: 0 }}
                        animate={{ x: 0, opacity: 1 }}
                        exit={{ x: -24, opacity: 0 }}
                        transition={{ duration: 0.2 }}
                        className="flex flex-1 flex-col pt-6"
                    >
                        <h1 className="font-display text-4xl leading-tight font-extrabold tracking-tight">
                            Bora entrar?
                        </h1>
                        <ul className="mt-5 space-y-2.5">
                            {GANHOS.map(({ icone: Icone, texto }) => (
                                <li
                                    key={texto}
                                    className="flex items-center gap-3 text-sm font-medium"
                                >
                                    <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary/15 text-primary">
                                        <Icone className="size-4" />
                                    </span>
                                    {texto}
                                </li>
                            ))}
                        </ul>
                        <p className="mt-5 text-sm text-muted">
                            Sem senha: entre com o Google ou receba um código no
                            seu e-mail.
                        </p>

                        <BotaoGoogle
                            className="mt-8"
                            bloqueado={!aceite || entrarGoogle.isPending}
                            onBloqueado={() => {
                                if (!aceite) {
                                    vibrar(60);
                                    setAvisoAceite(true);
                                }
                            }}
                            onCredencial={(idToken) =>
                                entrarGoogle.mutate(idToken, {
                                    onSuccess: seguirDepoisDeEntrar,
                                    onError: () => vibrar(60),
                                })
                            }
                        />
                        {(avisoAceite && !aceite) || erroGoogle ? (
                            <p
                                role="alert"
                                className="mt-3 text-sm text-danger"
                            >
                                {avisoAceite && !aceite
                                    ? 'Marque a caixa dos termos lá embaixo para continuar.'
                                    : erroGoogle}
                            </p>
                        ) : null}

                        <div className="mt-6">
                            <Campo
                                rotulo="Seu e-mail"
                                type="email"
                                inputMode="email"
                                autoComplete="email"
                                autoCapitalize="none"
                                spellCheck={false}
                                placeholder="voce@exemplo.com"
                                value={email}
                                onChange={(event) =>
                                    setEmail(event.target.value)
                                }
                                erro={erroEmail}
                            />
                        </div>

                        <div className="mt-auto space-y-4 pt-8 pb-4">
                            <CaixaAceite marcada={aceite} onMudar={setAceite} />
                            <Botao
                                type="submit"
                                tamanho="lg"
                                className="w-full"
                                disabled={
                                    !FORMATO_EMAIL.test(emailLimpo) || !aceite
                                }
                                carregando={pedir.isPending}
                            >
                                Receber código
                            </Botao>
                        </div>
                    </motion.form>
                ) : (
                    <motion.div
                        key="codigo"
                        initial={{ x: 24, opacity: 0 }}
                        animate={{ x: 0, opacity: 1 }}
                        exit={{ x: 24, opacity: 0 }}
                        transition={{ duration: 0.2 }}
                        className="flex flex-1 flex-col pt-6"
                    >
                        <span className="flex size-14 items-center justify-center rounded-2xl bg-primary/15">
                            <MailCheck className="size-7 text-primary" />
                        </span>
                        <h1 className="mt-5 font-display text-4xl leading-tight font-extrabold tracking-tight">
                            Digite o código
                        </h1>
                        <p className="mt-2 text-muted">
                            Enviamos 6 números para{' '}
                            <span className="font-semibold break-all text-foreground">
                                {emailLimpo}
                            </span>
                            . Se não chegar em instantes, olhe o spam.
                        </p>

                        <motion.div
                            className="mt-8"
                            animate={
                                erroCodigo && !entrar.isPending
                                    ? { x: [0, -10, 10, -6, 6, 0] }
                                    : {}
                            }
                            transition={{ duration: 0.4 }}
                            key={entrar.failureCount + (erroCodigo ?? '')}
                        >
                            <OTPInput
                                maxLength={6}
                                value={codigo}
                                onChange={setCodigo}
                                onComplete={conferir}
                                autoFocus
                                inputMode="numeric"
                                autoComplete="one-time-code"
                                disabled={entrar.isPending}
                                containerClassName="flex justify-between gap-2"
                                render={({ slots }) => (
                                    <>
                                        {slots.map((slot, i) => (
                                            <div
                                                key={i}
                                                className={cn(
                                                    'flex h-16 flex-1 items-center justify-center rounded-2xl border bg-surface font-display text-3xl font-bold transition-colors',
                                                    slot.isActive
                                                        ? 'border-primary'
                                                        : 'border-border',
                                                    erroCodigo &&
                                                        'border-danger',
                                                )}
                                            >
                                                {slot.char ??
                                                    (slot.hasFakeCaret && (
                                                        <span className="h-8 w-0.5 animate-pulse bg-foreground" />
                                                    ))}
                                            </div>
                                        ))}
                                    </>
                                )}
                            />
                        </motion.div>
                        {erroCodigo && (
                            <p className="mt-3 text-sm text-danger">
                                {erroCodigo}
                            </p>
                        )}

                        <div className="mt-auto space-y-2 pt-8 pb-4">
                            <Botao
                                tamanho="lg"
                                className="w-full"
                                disabled={codigo.length !== 6}
                                carregando={
                                    entrar.isPending || aceitar.isPending
                                }
                                onClick={() => conferir(codigo)}
                            >
                                Entrar
                            </Botao>
                            <Botao
                                variante="fantasma"
                                className="w-full"
                                disabled={espera > 0}
                                carregando={pedir.isPending}
                                onClick={() => enviarCodigo()}
                            >
                                {espera > 0
                                    ? `Reenviar código em ${espera}s`
                                    : 'Reenviar código'}
                            </Botao>
                        </div>
                    </motion.div>
                )}
            </AnimatePresence>
        </div>
    );
}
