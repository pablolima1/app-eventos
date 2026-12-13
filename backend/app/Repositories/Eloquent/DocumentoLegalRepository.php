<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\TipoDocumentoLegal;
use App\Models\Consentimento;
use App\Models\DocumentoLegal;
use App\Models\User;
use App\Repositories\Contracts\DocumentoLegalRepositoryInterface;
use Illuminate\Support\Collection;

final class DocumentoLegalRepository implements DocumentoLegalRepositoryInterface
{
    public function vigentes(): Collection
    {
        return collect(TipoDocumentoLegal::cases())
            ->map(fn (TipoDocumentoLegal $tipo): ?DocumentoLegal => $this->vigente($tipo))
            ->filter()
            ->values();
    }

    public function vigente(TipoDocumentoLegal $tipo): ?DocumentoLegal
    {
        return DocumentoLegal::query()
            ->where('tipo', $tipo)
            ->where('publicado_em', '<=', now())
            ->latest('publicado_em')
            ->latest('id')
            ->first();
    }

    public function aceitosPor(User $user): array
    {
        return array_values($user->consentimentos()
            ->pluck('documento_legal_id')
            ->map(fn (mixed $id): int => is_numeric($id) ? (int) $id : 0)
            ->all());
    }

    public function registrarAceite(User $user, DocumentoLegal $documento, ?string $ip): void
    {
        Consentimento::query()->firstOrCreate(
            ['user_id' => $user->id, 'documento_legal_id' => $documento->id],
            ['aceito_em' => now(), 'ip' => $ip],
        );
    }
}
