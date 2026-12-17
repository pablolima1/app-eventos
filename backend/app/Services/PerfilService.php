<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\PerfilFormData;
use App\Models\User;
use App\Repositories\Contracts\CidadeRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Support\Imagem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Optional;
use Throwable;

final class PerfilService
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly CidadeRepositoryInterface $cidadeRepository,
        private readonly ImagemService $imagemService,
    ) {}

    /** Lado da foto de perfil gravada: cobre o maior avatar do app (96px) em telas 3x, com folga. */
    public const int LADO_FOTO = 512;

    public function carregar(User $user): User
    {
        return $user->loadMissing('cidade');
    }

    /**
     * A data de nascimento só é informada uma vez: é ela que garante a idade mínima e o perfil do público.
     *
     * @throws ValidationException
     */
    public function atualizar(User $user, PerfilFormData $dados): User
    {
        $atributos = array_filter([
            'name' => $dados->nome,
            'genero' => $dados->genero,
            'instagram' => $dados->instagram,
            'bio' => $dados->bio,
            'visibilidade_padrao' => $dados->visibilidade_padrao,
        ], fn (mixed $valor): bool => ! $valor instanceof Optional);

        if (! $dados->data_nascimento instanceof Optional) {
            if ($user->data_nascimento !== null && $user->data_nascimento->toDateString() !== $dados->data_nascimento) {
                throw ValidationException::withMessages([
                    'data_nascimento' => 'A data de nascimento não pode ser alterada. Fale com o suporte.',
                ]);
            }

            $atributos['data_nascimento'] = $dados->data_nascimento;
        }

        if (! $dados->cidade instanceof Optional) {
            $atributos['cidade_id'] = $dados->cidade === null ? null
                : $this->cidadeRepository->findActiveBySlug($dados->cidade)?->id;
        }

        $this->userRepository->update($user, $atributos);

        return $user->load('cidade');
    }

    /**
     * Grava a nova foto (quadrada, WebP, sem EXIF) e só então apaga a anterior.
     *
     * @throws ValidationException quando o arquivo não é uma imagem legível
     */
    public function trocarFoto(User $user, UploadedFile $foto): User
    {
        $anterior = $user->avatar_path;
        $nova = $this->imagemService->salvarQuadrada($foto, 'avatares', self::LADO_FOTO, 'foto');

        try {
            $this->userRepository->forceUpdate($user, ['avatar_path' => $nova]);
        } catch (Throwable $erro) {
            Storage::disk(Imagem::DISCO)->delete($nova);

            throw $erro;
        }

        $this->apagarArquivo($anterior);

        return $user->load('cidade');
    }

    public function removerFoto(User $user): User
    {
        $anterior = $user->avatar_path;

        $this->userRepository->forceUpdate($user, ['avatar_path' => null]);
        $this->apagarArquivo($anterior);

        return $user->load('cidade');
    }

    public function apagarArquivo(?string $avatar): void
    {
        if ($avatar !== null) {
            Storage::disk(Imagem::DISCO)->delete($avatar);
        }
    }
}
