import { Camera } from 'lucide-react';
import { useCallback, useRef, useState } from 'react';
import type { ChangeEvent } from 'react';
import { toast } from 'sonner';
import { AjustarFoto } from '@/components/ajustar-foto';
import { Avatar } from '@/components/avatar';
import { Botao, Girando } from '@/components/botao';
import { Painel } from '@/components/painel';
import { ApiError } from '@/lib/api';
import { useRemoverFoto, useTrocarFoto } from '@/lib/consultas';
import { lerFoto, recortarFoto } from '@/lib/foto';
import type { Recorte } from '@/lib/foto';
import { vibrar } from '@/lib/utils';

type Escolhida = { arquivo: File; foto: ImageBitmap };

/**
 * Foto do próprio perfil: toque para escolher da galeria (ou tirar uma), ajuste o enquadramento
 * e, se já tiver foto, troque ou remova.
 */
export function FotoPerfil({ perfil }: { perfil: App.Data.PerfilData }) {
    const entrada = useRef<HTMLInputElement>(null);
    const trocar = useTrocarFoto();
    const remover = useRemoverFoto();
    const [preparando, setPreparando] = useState(false);
    const [opcoes, setOpcoes] = useState(false);
    const [escolhida, setEscolhida] = useState<Escolhida | null>(null);
    const ocupado = preparando || trocar.isPending || remover.isPending;
    const temFoto = perfil.avatar_url !== null;

    const escolher = () => {
        setOpcoes(false);
        entrada.current?.click();
    };

    const enviar = (foto: Blob) =>
        trocar.mutate(foto, {
            onSuccess: () => {
                vibrar(15);
                toast.success('Foto atualizada');
            },
            onError: (erro) =>
                toast.error(
                    (erro instanceof ApiError
                        ? erro.campo('foto')
                        : undefined) ??
                        'Não deu para enviar a foto. Tente de novo.',
                ),
        });

    const selecionar = async (event: ChangeEvent<HTMLInputElement>) => {
        const arquivo = event.target.files?.[0];
        event.target.value = '';

        if (!arquivo) {
            return;
        }

        setPreparando(true);
        const foto = await lerFoto(arquivo);
        setPreparando(false);

        // O navegador não leu a foto: vai como está, e o servidor recorta o centro.
        if (!foto) {
            enviar(arquivo);

            return;
        }

        setEscolhida({ arquivo, foto });
    };

    const cancelar = useCallback(() => {
        setEscolhida((atual) => {
            atual?.foto.close();

            return null;
        });
    }, []);

    const confirmar = async (recorte: Recorte) => {
        if (!escolhida) {
            return;
        }

        setEscolhida(null);
        setPreparando(true);
        const foto = await recortarFoto(escolhida.foto, recorte);
        escolhida.foto.close();
        setPreparando(false);
        enviar(foto ?? escolhida.arquivo);
    };

    return (
        <>
            <button
                type="button"
                onClick={() => (temFoto ? setOpcoes(true) : escolher())}
                disabled={ocupado}
                aria-label={
                    temFoto ? 'Trocar ou remover a foto' : 'Adicionar foto'
                }
                className="relative shrink-0 rounded-full focus-visible:outline-2 focus-visible:outline-primary"
            >
                <Avatar
                    nome={perfil.nome || '?'}
                    url={perfil.avatar_url}
                    semente={perfil.public_id}
                    className="size-16 text-xl"
                />
                {ocupado ? (
                    <span className="absolute inset-0 flex items-center justify-center rounded-full bg-black/50">
                        <Girando className="size-5 text-white" />
                    </span>
                ) : (
                    <span className="absolute -right-1 -bottom-1 flex size-7 items-center justify-center rounded-full border-2 border-background bg-primary text-primary-foreground">
                        <Camera className="size-3.5" />
                    </span>
                )}
            </button>

            <input
                ref={entrada}
                type="file"
                accept="image/*"
                className="hidden"
                onChange={(event) => void selecionar(event)}
            />

            {escolhida && (
                <AjustarFoto
                    foto={escolhida.foto}
                    onCancelar={cancelar}
                    onConfirmar={(recorte) => void confirmar(recorte)}
                />
            )}

            <Painel
                aberto={opcoes}
                onFechar={() => setOpcoes(false)}
                titulo="Foto do perfil"
            >
                <div className="space-y-2">
                    <Botao tamanho="lg" className="w-full" onClick={escolher}>
                        Trocar foto
                    </Botao>
                    <Botao
                        variante="secundario"
                        tamanho="lg"
                        className="w-full text-danger"
                        onClick={() => {
                            setOpcoes(false);
                            remover.mutate(undefined, {
                                onSuccess: () => toast.success('Foto removida'),
                                onError: () =>
                                    toast.error(
                                        'Não deu para remover. Tente de novo.',
                                    ),
                            });
                        }}
                    >
                        Remover foto
                    </Botao>
                    <Botao
                        variante="fantasma"
                        className="w-full"
                        onClick={() => setOpcoes(false)}
                    >
                        Cancelar
                    </Botao>
                </div>
            </Painel>
        </>
    );
}
