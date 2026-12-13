<?php

declare(strict_types=1);

namespace App\Data;

use App\Support\Imagem;
use Spatie\LaravelData\Data;

/**
 * Imagem pronta para o <img>: `url` (maior versão), `srcset`, proporção e a cor de fundo
 * para mostrar enquanto carrega.
 */
final class ImagemData extends Data
{
    public function __construct(
        public string $url,
        public string $srcset,
        public int $largura,
        public int $altura,
        public string $cor,
    ) {}

    public static function fromImagem(Imagem $imagem): self
    {
        return new self(
            url: $imagem->url(),
            srcset: $imagem->srcset(),
            largura: $imagem->largura,
            altura: $imagem->altura,
            cor: $imagem->cor,
        );
    }
}
