<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * Imagem enviada pelo painel, já processada: versões WebP em `{pasta}/{largura}.webp` no disco `public`.
 */
final readonly class Imagem
{
    public const string DISCO = 'public';

    /**
     * @param  non-empty-list<int>  $larguras  Larguras geradas, em ordem crescente
     */
    public function __construct(
        public string $pasta,
        public string $cor,
        public int $largura,
        public int $altura,
        public array $larguras,
    ) {
        if (preg_match('/^#[0-9a-f]{6}$/', $cor) !== 1) {
            throw new InvalidArgumentException('Imagem inválida.');
        }
    }

    public function caminho(int $largura): string
    {
        return "{$this->pasta}/{$largura}.webp";
    }

    public function url(?int $largura = null): string
    {
        return Storage::disk(self::DISCO)->url($this->caminho($largura ?? max($this->larguras)));
    }

    /**
     * Valor do atributo `srcset` do <img>: "…/480.webp 480w, …/960.webp 960w".
     */
    public function srcset(): string
    {
        return implode(', ', array_map(fn (int $largura): string => $this->url($largura)." {$largura}w", $this->larguras));
    }

    /**
     * @return array{pasta: string, cor: string, largura: int, altura: int, larguras: non-empty-list<int>}
     */
    public function toArray(): array
    {
        return [
            'pasta' => $this->pasta,
            'cor' => $this->cor,
            'largura' => $this->largura,
            'altura' => $this->altura,
            'larguras' => $this->larguras,
        ];
    }

    /**
     * @param  array<mixed>  $dados
     */
    public static function fromArray(array $dados): self
    {
        $larguras = $dados['larguras'] ?? null;

        if (! is_string($dados['pasta'] ?? null) || ! is_string($dados['cor'] ?? null)
            || ! is_int($dados['largura'] ?? null) || ! is_int($dados['altura'] ?? null)
            || ! is_array($larguras) || ! array_is_list($larguras)) {
            throw new InvalidArgumentException('Imagem inválida.');
        }

        return new self(
            pasta: $dados['pasta'],
            cor: $dados['cor'],
            largura: $dados['largura'],
            altura: $dados['altura'],
            larguras: self::larguras($larguras),
        );
    }

    /**
     * @param  list<mixed>  $larguras
     * @return non-empty-list<int>
     */
    private static function larguras(array $larguras): array
    {
        $validas = [];

        foreach ($larguras as $largura) {
            $validas[] = is_int($largura) ? $largura : throw new InvalidArgumentException('Imagem inválida.');
        }

        return $validas !== [] ? $validas : throw new InvalidArgumentException('Imagem inválida.');
    }
}
