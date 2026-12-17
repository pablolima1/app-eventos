<?php

use App\Services\ImagemService;
use App\Support\Imagem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Storage::fake('public');
    $this->imagens = app(ImagemService::class);
});

/**
 * JPEG de uma cor só, para conferir a cor predominante.
 */
function jpegDeCor(int $largura, int $altura, array $rgb): UploadedFile
{
    $imagem = imagecreatetruecolor($largura, $altura);
    imagefill($imagem, 0, 0, imagecolorallocate($imagem, ...$rgb));
    $caminho = tempnam(sys_get_temp_dir(), 'img').'.jpg';
    imagejpeg($imagem, $caminho, 95);

    return new UploadedFile($caminho, 'foto.jpg', 'image/jpeg', null, true);
}

it('gera as versões WebP menores que a original, mais a original', function (int $largura, array $esperadas) {
    $imagem = $this->imagens->salvar(UploadedFile::fake()->image('flyer.jpg', $largura, 1000), 'eventos');

    expect($imagem->larguras)->toBe($esperadas)
        ->and($imagem->largura)->toBe($largura)
        ->and($imagem->altura)->toBe(1000)
        ->and($imagem->pasta)->toStartWith('eventos/');

    foreach ($esperadas as $esperada) {
        $arquivo = Storage::disk('public')->get($imagem->caminho($esperada));
        expect(getimagesizefromstring((string) $arquivo))
            ->{0}->toBe($esperada)
            ->mime->toBe('image/webp');
    }
})->with([
    'foto grande' => [3000, [480, 960, 1600]],
    'post do Instagram' => [1080, [480, 960, 1080]],
    'pequena' => [700, [480, 700]],
]);

it('calcula a cor predominante', function () {
    $imagem = $this->imagens->salvar(jpegDeCor(800, 600, [200, 30, 60]), 'eventos');

    expect($imagem->cor)->toMatch('/^#c[89a-f]1[c-f]3[a-f]$/');
});

it('recusa arquivos que não são imagem', function () {
    $this->imagens->salvar(UploadedFile::fake()->create('flyer.jpg', 10, 'image/jpeg'), 'eventos');
})->throws(ValidationException::class);

describe('troca de imagem', function () {
    it('apaga a imagem antiga depois de gravar a nova', function () {
        $antiga = $this->imagens->salvar(UploadedFile::fake()->image('a.jpg', 800, 600), 'eventos');

        $nova = $this->imagens->aplicar($antiga, UploadedFile::fake()->image('b.jpg', 800, 600), false, 'eventos', fn (?Imagem $imagem) => $imagem);

        Storage::disk('public')->assertMissing($antiga->caminho(800));
        Storage::disk('public')->assertExists($nova->caminho(800));
    });

    it('mantém a antiga e apaga a nova quando a gravação falha', function () {
        $antiga = $this->imagens->salvar(UploadedFile::fake()->image('a.jpg', 800, 600), 'eventos');

        expect(fn () => $this->imagens->aplicar($antiga, UploadedFile::fake()->image('b.jpg', 800, 600), false, 'eventos', function (?Imagem $imagem) {
            throw new RuntimeException('falhou');
        }))->toThrow(RuntimeException::class);

        Storage::disk('public')->assertExists($antiga->caminho(800));
        expect(Storage::disk('public')->allFiles('eventos'))->toHaveCount(2);
    });

    it('remove a imagem quando pedido e mantém quando nada muda', function () {
        $imagem = $this->imagens->salvar(UploadedFile::fake()->image('a.jpg', 800, 600), 'eventos');

        expect($this->imagens->aplicar($imagem, null, false, 'eventos', fn (?Imagem $i) => $i))->toBe($imagem);
        Storage::disk('public')->assertExists($imagem->caminho(800));

        expect($this->imagens->aplicar($imagem, null, true, 'eventos', fn (?Imagem $i) => $i))->toBeNull();
        Storage::disk('public')->assertMissing($imagem->caminho(800));
    });
});

it('recorta o centro da foto quadrada sem aumentar fotos pequenas', function (int $largura, int $altura, int $lado) {
    $caminho = $this->imagens->salvarQuadrada(UploadedFile::fake()->image('eu.jpg', $largura, $altura), 'avatares', 512, 'foto');

    expect($caminho)->toStartWith('avatares/')->toEndWith('.webp')
        ->and(getimagesizefromstring((string) Storage::disk('public')->get($caminho)))
        ->{0}->toBe($lado)->{1}->toBe($lado);
})->with([
    'retrato grande' => [900, 1600, 512],
    'paisagem pequena' => [400, 300, 300],
]);
