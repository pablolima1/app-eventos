<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Imagem;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Converte o upload em WebP nas larguras usadas pelo app e calcula a cor predominante.
 * O arquivo original não é guardado (fotos de celular têm GPS no EXIF).
 */
final class ImagemService
{
    /** @var list<int> */
    public const array LARGURAS = [480, 960, 1600];

    public const int QUALIDADE = 80;

    /** Acima disso o GD gastaria memória demais (≈ 4 bytes por pixel). */
    public const int MAX_PIXELS = 40_000_000;

    /**
     * @param  string  $prefixo  Pasta base no disco público, ex.: "eventos"
     *
     * @throws ValidationException quando o arquivo não é uma imagem legível
     */
    public function salvar(UploadedFile $arquivo, string $prefixo, string $campo = 'capa'): Imagem
    {
        $imagem = $this->abrir($arquivo, $campo);
        $largura = imagesx($imagem);
        $altura = imagesy($imagem);
        $pasta = $prefixo.'/'.Str::lower((string) Str::ulid());
        $larguras = $this->larguras($largura);
        $disco = Storage::disk(Imagem::DISCO);

        foreach ($larguras as $destino) {
            $versao = $destino === $largura ? $imagem : imagescale($imagem, $destino, -1, IMG_BICUBIC);

            if ($versao === false) {
                throw ValidationException::withMessages([$campo => 'Não foi possível processar esta imagem.']);
            }

            imagesavealpha($versao, true);
            ob_start();
            imagewebp($versao, null, self::QUALIDADE);
            $disco->put("{$pasta}/{$destino}.webp", (string) ob_get_clean());
        }

        return new Imagem(
            pasta: $pasta,
            cor: $this->corPredominante($imagem),
            largura: $largura,
            altura: $altura,
            larguras: $larguras,
        );
    }

    /**
     * Foto quadrada (ex.: foto de perfil): recorta o centro e grava um único WebP de `$lado` pixels
     * (menor se a original for menor).
     *
     * @return string Caminho do arquivo no disco público, ex.: "avatares/01jf….webp"
     *
     * @throws ValidationException quando o arquivo não é uma imagem legível
     */
    public function salvarQuadrada(UploadedFile $arquivo, string $prefixo, int $lado, string $campo): string
    {
        $imagem = $this->abrir($arquivo, $campo);
        $menor = min(imagesx($imagem), imagesy($imagem));
        $destino = max(1, min($lado, $menor));
        $quadrada = imagecreatetruecolor($destino, $destino);

        imagealphablending($quadrada, false);
        imagesavealpha($quadrada, true);
        imagecopyresampled(
            $quadrada,
            $imagem,
            0,
            0,
            intdiv(imagesx($imagem) - $menor, 2),
            intdiv(imagesy($imagem) - $menor, 2),
            $destino,
            $destino,
            $menor,
            $menor,
        );

        $caminho = $prefixo.'/'.Str::lower((string) Str::ulid()).'.webp';
        ob_start();
        imagewebp($quadrada, null, self::QUALIDADE);
        Storage::disk(Imagem::DISCO)->put($caminho, (string) ob_get_clean());

        return $caminho;
    }

    /**
     * Troca a imagem de um registro: grava a nova (ou remove a atual) via `$gravar` e só então apaga os
     * arquivos antigos. Se a gravação falhar, apaga os arquivos novos e mantém os antigos.
     *
     * @template T
     *
     * @param  callable(Imagem|null): T  $gravar  Recebe a imagem que o registro deve passar a ter
     * @return T
     */
    public function aplicar(?Imagem $atual, ?UploadedFile $nova, bool $remover, string $prefixo, callable $gravar): mixed
    {
        $enviada = $nova !== null ? $this->salvar($nova, $prefixo) : null;
        $resultado = $enviada ?? ($remover ? null : $atual);

        try {
            $retorno = $gravar($resultado);
        } catch (Throwable $erro) {
            $this->remover($enviada);

            throw $erro;
        }

        if ($atual !== null && $resultado !== $atual) {
            $this->remover($atual);
        }

        return $retorno;
    }

    /**
     * Copia os arquivos para uma pasta nova (ex.: ao duplicar um evento), para cada registro
     * poder trocar ou apagar a própria imagem.
     */
    public function copiar(Imagem $imagem, string $prefixo): Imagem
    {
        $pasta = $prefixo.'/'.Str::lower((string) Str::ulid());
        $copia = new Imagem($pasta, $imagem->cor, $imagem->largura, $imagem->altura, $imagem->larguras);

        foreach ($imagem->larguras as $largura) {
            Storage::disk(Imagem::DISCO)->copy($imagem->caminho($largura), $copia->caminho($largura));
        }

        return $copia;
    }

    public function remover(?Imagem $imagem): void
    {
        if ($imagem !== null) {
            Storage::disk(Imagem::DISCO)->deleteDirectory($imagem->pasta);
        }
    }

    /**
     * Lê o upload já com a rotação do EXIF aplicada.
     *
     * @throws ValidationException quando o arquivo não é uma imagem legível
     */
    private function abrir(UploadedFile $arquivo, string $campo): GdImage
    {
        $caminho = $arquivo->getRealPath();
        $info = $caminho !== false ? @getimagesize($caminho) : false;

        if ($caminho === false || $info === false || $info[0] * $info[1] > self::MAX_PIXELS) {
            throw ValidationException::withMessages([$campo => 'Não foi possível ler esta imagem. Envie um JPG, PNG ou WebP.']);
        }

        $conteudo = file_get_contents($caminho);
        $original = $conteudo !== false ? @imagecreatefromstring($conteudo) : false;

        if ($original === false) {
            throw ValidationException::withMessages([$campo => 'Não foi possível ler esta imagem. Envie um JPG, PNG ou WebP.']);
        }

        imagepalettetotruecolor($original);

        return $this->corrigirOrientacao($original, $caminho, $info[2]);
    }

    /**
     * Larguras padrão menores que a original, mais a original quando ela fica entre duas delas.
     *
     * @return non-empty-list<int>
     */
    private function larguras(int $original): array
    {
        $maior = max(self::LARGURAS);
        $larguras = array_values(array_filter(self::LARGURAS, fn (int $largura): bool => $largura < min($original, $maior)));
        $larguras[] = min($original, $maior);

        return $larguras;
    }

    /**
     * Fotos de celular vêm "deitadas" com a rotação só no EXIF.
     */
    private function corrigirOrientacao(GdImage $imagem, string $caminho, int $tipo): GdImage
    {
        if ($tipo !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $imagem;
        }

        $exif = @exif_read_data($caminho);
        $orientacao = is_array($exif) && is_int($exif['Orientation'] ?? null) ? $exif['Orientation'] : 1;

        $angulo = match ($orientacao) {
            3 => 180,
            6 => 270,
            8 => 90,
            default => 0,
        };

        return $angulo === 0 ? $imagem : (imagerotate($imagem, $angulo, 0) ?: $imagem);
    }

    private function corPredominante(GdImage $imagem): string
    {
        $pixel = imagescale($imagem, 1, 1, IMG_BILINEAR_FIXED);
        $rgb = $pixel !== false ? imagecolorat($pixel, 0, 0) : false;

        if ($rgb === false) {
            return '#1f1f23';
        }

        return sprintf('#%02x%02x%02x', ($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF);
    }
}
