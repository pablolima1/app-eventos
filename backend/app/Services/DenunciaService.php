<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\DenunciaFormData;
use App\Enums\MotivoDenuncia;
use App\Enums\TipoAlvoDenuncia;
use App\Enums\TipoEvento;
use App\Models\Denuncia;
use App\Models\Evento;
use App\Models\User;
use App\Repositories\Contracts\AgendaRepositoryInterface;
use App\Repositories\Contracts\DenunciaRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;

/**
 * Denúncias feitas pelo app. Vão para a fila de moderação do painel.
 */
final class DenunciaService
{
    public function __construct(
        private readonly DenunciaRepositoryInterface $denunciaRepository,
        private readonly UserRepositoryInterface $userRepository,
        private readonly AgendaRepositoryInterface $agendaRepository,
    ) {}

    /**
     * Denunciar de novo o mesmo alvo, enquanto a primeira denúncia não foi analisada, só atualiza o relato.
     *
     * @throws ModelNotFoundException|ValidationException
     */
    public function denunciar(User $denunciante, DenunciaFormData $dados): Denuncia
    {
        $alvo = $this->alvo($dados);

        if ($alvo instanceof User && $alvo->is($denunciante)) {
            throw ValidationException::withMessages(['alvo' => 'Você não pode denunciar a própria conta.']);
        }

        // "Estava fechado" é só para o horário de funcionamento de um local.
        if ($dados->motivo === MotivoDenuncia::LocalFechado
            && ! ($alvo instanceof Evento && $alvo->tipo === TipoEvento::Funcionamento)) {
            throw ValidationException::withMessages(['motivo' => 'Escolha outro motivo.']);
        }

        $atributos = ['motivo' => $dados->motivo, 'descricao' => $dados->descricao];
        $pendente = $this->denunciaRepository->findPendingBy($denunciante, $alvo);

        if ($pendente !== null) {
            return $this->denunciaRepository->update($pendente, $atributos);
        }

        return $this->denunciaRepository->createFor($denunciante, $alvo, $atributos);
    }

    /**
     * @throws ModelNotFoundException
     */
    private function alvo(DenunciaFormData $dados): Model
    {
        return match ($dados->tipo) {
            TipoAlvoDenuncia::Usuario => $this->userRepository->findActiveByPublicId($dados->alvo)
                ?? throw (new ModelNotFoundException)->setModel(User::class),
            TipoAlvoDenuncia::Evento => $this->agendaRepository->findVisivelBySlug($dados->alvo)
                ?? throw (new ModelNotFoundException)->setModel(Evento::class),
        };
    }
}
