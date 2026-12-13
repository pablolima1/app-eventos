import { Download, Instagram, Link2, Share2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { Botao, Girando } from '@/components/botao';
import { Painel } from '@/components/painel';
import { capaParaStory } from '@/lib/consultas';
import { diaRelativo, hora } from '@/lib/formatters';
import { rotas } from '@/lib/rotas';
import { gerarStory, textosDoStory } from '@/lib/story';

type Props = {
    aberto: boolean;
    onFechar: () => void;
    evento: App.Data.EventoResumoData;
    status: App.Enums.StatusPresenca | null;
};

type Imagem = { arquivo: File; url: string };

/**
 * Painel de compartilhar: gera a imagem do Story ("Eu vou! · 47 confirmados") e oferece postar,
 * baixar ou só mandar o link.
 */
export function CompartilharStory({ aberto, onFechar, evento, status }: Props) {
    const [imagem, setImagem] = useState<Imagem | null>(null);
    const [erro, setErro] = useState(false);
    const url = `${window.location.origin}${rotas.evento(evento.slug)}`;
    const texto = `${evento.titulo} · ${diaRelativo(evento.inicia_em)} às ${hora(evento.inicia_em)} no ${evento.local.nome}`;
    const chave = `${evento.slug}|${status}|${evento.total_vou}|${evento.termometro}`;

    useEffect(() => {
        if (!aberto) {
            return;
        }

        let ativo = true;
        let gerada: string | null = null;
        setImagem(null);
        setErro(false);

        const temCapa = evento.capa !== null;

        void (
            temCapa
                ? capaParaStory(evento.slug).catch(() => null)
                : Promise.resolve(null)
        )
            .then((capa) =>
                gerarStory(
                    textosDoStory(evento, status, window.location.origin),
                    evento.slug,
                    capa,
                ),
            )
            .then((blob) => {
                if (!ativo) {
                    return;
                }

                gerada = URL.createObjectURL(blob);
                setImagem({
                    arquivo: new File([blob], `${evento.slug}.jpg`, {
                        type: 'image/jpeg',
                    }),
                    url: gerada,
                });
            })
            .catch(() => ativo && setErro(true));

        return () => {
            ativo = false;

            if (gerada) {
                URL.revokeObjectURL(gerada);
            }
        };
        // `chave` resume o que muda na imagem; `evento` muda de referência a cada busca.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [aberto, chave]);

    const podeCompartilharArquivo =
        imagem !== null &&
        typeof navigator.canShare === 'function' &&
        navigator.canShare({ files: [imagem.arquivo] });

    const postar = async () => {
        if (!imagem) {
            return;
        }

        // O Instagram ignora o texto: o link vai copiado para colar no adesivo "Link".
        await navigator.clipboard.writeText(url).catch(() => undefined);
        await navigator
            .share({
                files: [imagem.arquivo],
                title: evento.titulo,
                text: `${texto}\n${url}`,
            })
            .catch(() => undefined);
    };

    const baixar = () => {
        if (!imagem) {
            return;
        }

        const link = document.createElement('a');
        link.href = imagem.url;
        link.download = imagem.arquivo.name;
        link.click();
    };

    const enviarLink = async () => {
        if (navigator.share) {
            await navigator
                .share({ title: evento.titulo, text: texto, url })
                .catch(() => undefined);

            return;
        }

        await navigator.clipboard.writeText(`${texto}\n${url}`);
        toast.success('Link copiado');
    };

    return (
        <Painel aberto={aberto} onFechar={onFechar} titulo="Chame a galera">
            <div className="mx-auto flex aspect-[9/16] h-[min(52svh,28rem)] items-center justify-center overflow-hidden rounded-2xl bg-surface-2">
                {imagem ? (
                    <img
                        src={imagem.url}
                        alt={`Imagem para o Story de ${evento.titulo}`}
                        className="size-full object-cover"
                    />
                ) : erro ? (
                    <p className="px-6 text-center text-sm text-muted">
                        Não deu para gerar a imagem. Mande o link.
                    </p>
                ) : (
                    <Girando />
                )}
            </div>

            <div className="mt-5 grid gap-3">
                {podeCompartilharArquivo ? (
                    <Botao tamanho="lg" onClick={() => void postar()}>
                        <Instagram className="size-5" /> Postar no Story
                    </Botao>
                ) : (
                    <Botao tamanho="lg" onClick={baixar} disabled={!imagem}>
                        <Download className="size-5" /> Baixar imagem
                    </Botao>
                )}
                <Botao
                    tamanho="lg"
                    variante="secundario"
                    onClick={() => void enviarLink()}
                >
                    {typeof navigator.share === 'function' ? (
                        <Share2 className="size-5" />
                    ) : (
                        <Link2 className="size-5" />
                    )}
                    Enviar o link
                </Botao>
            </div>
            {podeCompartilharArquivo && (
                <p className="mt-3 text-center text-xs text-muted">
                    O link do evento fica copiado: no Story, cole com o adesivo
                    “Link”.
                </p>
            )}
        </Painel>
    );
}
