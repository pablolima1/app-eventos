import { dataCompleta, faixaTermometro } from '@/lib/formatters';
import type { FaixaTermometro } from '@/lib/formatters';
import { rotas } from '@/lib/rotas';
import { matizDe } from '@/lib/utils';

/** Tamanho do Story do Instagram (9:16). */
export const LARGURA_STORY = 1080;
export const ALTURA_STORY = 1920;

/** Abaixo disso a contagem fica de fora: "1 confirmado" mais afasta do que chama. */
const MINIMO_PARA_CONTAR = 5;

export type TextosStory = {
    chamada: string;
    titulo: string;
    quando: string;
    onde: string;
    confirmados: string | null;
    termometro: FaixaTermometro | null;
    link: string;
};

/** O que vai escrito na imagem, conforme a presença de quem compartilha. */
export function textosDoStory(
    evento: App.Data.EventoResumoData,
    status: App.Enums.StatusPresenca | null,
    origem: string,
): TextosStory {
    const chamada =
        status === 'vou'
            ? 'Eu vou! 🎉'
            : status === 'talvez'
              ? 'Talvez eu vá 👀'
              : 'Bora? 👀';

    return {
        chamada,
        titulo: evento.titulo,
        quando: dataCompleta(evento.inicia_em),
        onde: `${evento.local.nome} · ${evento.local.cidade}`,
        confirmados:
            evento.total_vou >= MINIMO_PARA_CONTAR
                ? `${evento.total_vou} confirmados`
                : null,
        termometro: faixaTermometro(evento.termometro),
        link: `${origem.replace(/^https?:\/\//, '')}${rotas.evento(evento.slug)}`,
    };
}

/**
 * Quebra o texto em linhas que cabem na largura. Passando do máximo, a última termina em "…".
 * `medir` devolve a largura do texto (no canvas, `ctx.measureText(t).width`).
 */
export function quebrarLinhas(
    texto: string,
    largura: number,
    maximo: number,
    medir: (t: string) => number,
): string[] {
    const linhas: string[] = [];
    let atual = '';

    for (const palavra of texto.trim().split(/\s+/)) {
        const tentativa = atual ? `${atual} ${palavra}` : palavra;

        if (medir(tentativa) <= largura || !atual) {
            atual = tentativa;
        } else {
            linhas.push(atual);
            atual = palavra;
        }
    }

    if (atual) {
        linhas.push(atual);
    }

    if (linhas.length <= maximo) {
        return linhas;
    }

    let ultima = linhas[maximo - 1] ?? '';

    while (ultima.includes(' ') && medir(`${ultima}…`) > largura) {
        ultima = ultima.slice(0, ultima.lastIndexOf(' '));
    }

    return [...linhas.slice(0, maximo - 1), `${ultima}…`];
}

type Cores = {
    fundo: string;
    texto: string;
    suave: string;
    primaria: string;
    morna: string;
    fria: string;
};

/** Cores do tema (tokens de src/app.css), lidas do CSS para o canvas. */
function coresDoTema(): Cores {
    const estilo = getComputedStyle(document.documentElement);
    const cor = (nome: string, padrao: string) =>
        estilo.getPropertyValue(`--color-${nome}`).trim() || padrao;

    return {
        fundo: cor('background', '#0a0a0d'),
        texto: cor('foreground', '#f6f5f2'),
        suave: cor('muted', '#9d9ca8'),
        primaria: cor('primary', '#ff5533'),
        morna: cor('warm', '#ffb020'),
        fria: cor('cool', '#5aa9ff'),
    };
}

const FONTE_TITULO =
    '"Bricolage Grotesque Variable", "Inter Variable", sans-serif';
const FONTE_TEXTO = '"Inter Variable", sans-serif';

/**
 * Desenha a imagem do Story: capa no alto, selo "Eu vou!", título, data, local, contagem e link.
 * Sem capa (ou se ela não carregar), usa o gradiente da capa gerada.
 */
export async function gerarStory(
    textos: TextosStory,
    slug: string,
    capa: Blob | null,
): Promise<Blob> {
    // As fontes do tema já costumam estar carregadas; se demorarem, desenha com a fonte reserva.
    await Promise.race([
        Promise.all([
            document.fonts.load(`800 100px ${FONTE_TITULO}`),
            document.fonts.load(`600 48px ${FONTE_TEXTO}`),
        ]),
        new Promise((resolve) => window.setTimeout(resolve, 2000)),
    ]).catch(() => undefined);

    const canvas = document.createElement('canvas');
    canvas.width = LARGURA_STORY;
    canvas.height = ALTURA_STORY;
    const ctx = canvas.getContext('2d');

    if (!ctx) {
        throw new Error('Canvas indisponível.');
    }

    const cores = coresDoTema();
    const margem = 72;
    const larguraUtil = LARGURA_STORY - margem * 2;
    const alturaCapa = 1240;
    const medir = (texto: string) => ctx.measureText(texto).width;

    ctx.fillStyle = cores.fundo;
    ctx.fillRect(0, 0, LARGURA_STORY, ALTURA_STORY);

    // Capa (ou gradiente), só na área de cima.
    ctx.save();
    ctx.beginPath();
    ctx.rect(0, 0, LARGURA_STORY, alturaCapa);
    ctx.clip();

    const imagem = capa ? await carregarImagem(capa).catch(() => null) : null;

    if (imagem) {
        // "cover": preenche a área cortando as sobras.
        const escala = Math.max(
            LARGURA_STORY / imagem.naturalWidth,
            alturaCapa / imagem.naturalHeight,
        );
        const w = imagem.naturalWidth * escala;
        const h = imagem.naturalHeight * escala;
        ctx.drawImage(
            imagem,
            (LARGURA_STORY - w) / 2,
            (alturaCapa - h) / 2,
            w,
            h,
        );
        URL.revokeObjectURL(imagem.src);
    } else {
        const matiz = matizDe(slug);
        ctx.fillStyle = `hsl(${matiz} 55% 18%)`;
        ctx.fillRect(0, 0, LARGURA_STORY, alturaCapa);
        manchaRadial(ctx, 920, 120, 900, `hsl(${(matiz + 40) % 360} 85% 58%)`);
        manchaRadial(
            ctx,
            100,
            alturaCapa * 0.75,
            800,
            `hsl(${(matiz + 320) % 360} 80% 45%)`,
        );
    }

    // Escurece o topo (interface do Instagram) e funde a capa no fundo.
    const topo = ctx.createLinearGradient(0, 0, 0, 260);
    topo.addColorStop(0, 'rgb(0 0 0 / 0.45)');
    topo.addColorStop(1, 'rgb(0 0 0 / 0)');
    ctx.fillStyle = topo;
    ctx.fillRect(0, 0, LARGURA_STORY, 260);

    const fusao = ctx.createLinearGradient(0, alturaCapa * 0.4, 0, alturaCapa);
    fusao.addColorStop(0, 'rgb(0 0 0 / 0)');
    fusao.addColorStop(1, cores.fundo);
    ctx.fillStyle = fusao;
    ctx.fillRect(0, alturaCapa * 0.4, LARGURA_STORY, alturaCapa * 0.6);
    ctx.restore();

    // Posições de baixo para cima: rodapé fixo, depois pílulas, local, data e título.
    const yLink = ALTURA_STORY - 120;
    const yRotuloLink = yLink - 64;
    const yPilulas = yRotuloLink - 150;
    const yOnde = yPilulas - 50;
    const yQuando = yOnde - 76;
    const yUltimaLinhaTitulo = yQuando - 110;

    ctx.textBaseline = 'alphabetic';
    ctx.font = `800 104px ${FONTE_TITULO}`;
    const linhasTitulo = quebrarLinhas(textos.titulo, larguraUtil, 3, medir);
    const alturaLinha = 108;
    const yPrimeiraLinha =
        yUltimaLinhaTitulo - (linhasTitulo.length - 1) * alturaLinha;

    desenharSelo(ctx, textos.chamada, margem, yPrimeiraLinha - 150, cores);

    ctx.fillStyle = cores.texto;
    ctx.font = `800 104px ${FONTE_TITULO}`;
    linhasTitulo.forEach((linha, i) => {
        ctx.fillText(linha, margem, yPrimeiraLinha + i * alturaLinha);
    });

    ctx.font = `600 50px ${FONTE_TEXTO}`;
    ctx.fillStyle = cores.texto;
    ctx.fillText(`📅  ${textos.quando}`, margem, yQuando);

    // Local com a cidade; se não couber, só o local (cortado se preciso).
    ctx.fillStyle = cores.suave;
    const larguraOnde = larguraUtil - medir('📍  ');
    const onde =
        medir(textos.onde) <= larguraOnde
            ? textos.onde
            : (quebrarLinhas(
                  textos.onde.split(' · ')[0] ?? textos.onde,
                  larguraOnde,
                  1,
                  medir,
              )[0] ?? '');
    ctx.fillText(`📍  ${onde}`, margem, yOnde);

    let x = margem;

    if (textos.confirmados) {
        x +=
            desenharPilula(
                ctx,
                `🔥 ${textos.confirmados}`,
                x,
                yPilulas,
                cores.texto,
                'rgb(255 255 255 / 0.12)',
            ) + 20;
    }

    if (textos.termometro) {
        const cor =
            [cores.fria, cores.morna, cores.primaria][
                textos.termometro.nivel - 1
            ] ?? cores.primaria;
        desenharPilula(
            ctx,
            textos.termometro.rotulo,
            x,
            yPilulas,
            cor,
            'rgb(255 255 255 / 0.08)',
        );
    }

    // Rodapé com o link.
    ctx.textAlign = 'center';
    ctx.font = `600 40px ${FONTE_TEXTO}`;
    ctx.fillStyle = cores.suave;
    ctx.fillText('Confirme também em', LARGURA_STORY / 2, yRotuloLink);
    ctx.font = `700 46px ${FONTE_TEXTO}`;
    ctx.fillStyle = cores.texto;
    ctx.fillText(
        quebrarLinhas(textos.link, larguraUtil, 1, medir)[0] ?? '',
        LARGURA_STORY / 2,
        yLink,
    );
    ctx.textAlign = 'start';

    return new Promise((resolve, reject) => {
        canvas.toBlob(
            (blob) =>
                blob
                    ? resolve(blob)
                    : reject(new Error('Não deu para gerar a imagem.')),
            'image/jpeg',
            0.9,
        );
    });
}

async function carregarImagem(arquivo: Blob): Promise<HTMLImageElement> {
    const imagem = new Image();
    imagem.src = URL.createObjectURL(arquivo);

    try {
        await imagem.decode();
    } catch (erro) {
        URL.revokeObjectURL(imagem.src);
        throw erro;
    }

    return imagem;
}

function manchaRadial(
    ctx: CanvasRenderingContext2D,
    x: number,
    y: number,
    raio: number,
    cor: string,
): void {
    const gradiente = ctx.createRadialGradient(x, y, 0, x, y, raio);
    gradiente.addColorStop(0, cor);
    gradiente.addColorStop(1, 'transparent');
    ctx.fillStyle = gradiente;
    ctx.fillRect(0, 0, LARGURA_STORY, ALTURA_STORY);
}

function desenharSelo(
    ctx: CanvasRenderingContext2D,
    texto: string,
    x: number,
    y: number,
    cores: Cores,
): void {
    ctx.save();
    ctx.font = `800 76px ${FONTE_TITULO}`;
    const largura = ctx.measureText(texto).width + 72;
    const altura = 112;
    ctx.translate(x, y);
    ctx.rotate((-4 * Math.PI) / 180);
    ctx.shadowColor = 'rgb(0 0 0 / 0.35)';
    ctx.shadowBlur = 30;
    ctx.shadowOffsetY = 10;
    ctx.fillStyle = cores.primaria;
    ctx.beginPath();
    ctx.roundRect(0, -altura / 2, largura, altura, altura / 2);
    ctx.fill();
    ctx.shadowColor = 'transparent';
    ctx.fillStyle = '#ffffff';
    ctx.textBaseline = 'middle';
    ctx.fillText(texto, 36, 4);
    ctx.restore();
}

/** Pílula com texto; devolve a largura ocupada. */
function desenharPilula(
    ctx: CanvasRenderingContext2D,
    texto: string,
    x: number,
    y: number,
    corTexto: string,
    corFundo: string,
): number {
    ctx.save();
    ctx.font = `700 42px ${FONTE_TEXTO}`;
    const largura = ctx.measureText(texto).width + 56;
    const altura = 84;
    ctx.fillStyle = corFundo;
    ctx.beginPath();
    ctx.roundRect(x, y, largura, altura, altura / 2);
    ctx.fill();
    ctx.fillStyle = corTexto;
    ctx.textBaseline = 'middle';
    ctx.fillText(texto, x + 28, y + altura / 2 + 2);
    ctx.restore();

    return largura;
}
