<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TipoDocumentoLegal;
use App\Models\DocumentoLegal;
use App\Models\User;
use App\Repositories\Contracts\DocumentoLegalRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Termos de uso e política de privacidade (LGPD): versão em vigor e prova do aceite de cada versão.
 */
final class DocumentoLegalService
{
    public function __construct(
        private readonly DocumentoLegalRepositoryInterface $documentoLegalRepository,
    ) {}

    /**
     * @return Collection<int, DocumentoLegal>
     */
    public function vigentes(): Collection
    {
        return $this->documentoLegalRepository->vigentes();
    }

    public function vigente(TipoDocumentoLegal $tipo): ?DocumentoLegal
    {
        return $this->documentoLegalRepository->vigente($tipo);
    }

    /**
     * Documentos em vigor que o usuário ainda não aceitou (na primeira entrada ou quando o texto muda).
     *
     * @return Collection<int, DocumentoLegal>
     */
    public function pendentes(User $user): Collection
    {
        $aceitos = $this->documentoLegalRepository->aceitosPor($user);

        return $this->vigentes()
            ->reject(fn (DocumentoLegal $documento): bool => in_array($documento->id, $aceitos, true))
            ->values();
    }

    public function temPendentes(User $user): bool
    {
        return $this->pendentes($user)->isNotEmpty();
    }

    /**
     * Registra o aceite das versões que a pessoa leu. Se alguma mudou enquanto ela lia, recusa:
     * ela precisa ver o texto novo antes.
     *
     * @param  array<string, string>  $versoes  tipo => versão lida (ex.: ['termos_uso' => '1.0'])
     *
     * @throws ValidationException
     */
    public function aceitar(User $user, array $versoes, ?string $ip): void
    {
        $pendentes = $this->pendentes($user);

        foreach ($pendentes as $documento) {
            if (($versoes[$documento->tipo->value] ?? null) !== $documento->versao) {
                throw ValidationException::withMessages([
                    'versoes' => "{$documento->tipo->label()} foi atualizada. Leia a versão nova para continuar.",
                ]);
            }
        }

        DB::transaction(function () use ($pendentes, $user, $ip): void {
            foreach ($pendentes as $documento) {
                $this->documentoLegalRepository->registrarAceite($user, $documento, $ip);
            }
        });
    }
}
