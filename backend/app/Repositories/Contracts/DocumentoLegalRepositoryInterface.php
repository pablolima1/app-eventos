<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\TipoDocumentoLegal;
use App\Models\DocumentoLegal;
use App\Models\User;
use App\Repositories\Eloquent\DocumentoLegalRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Support\Collection;

#[Bind(DocumentoLegalRepository::class)]
interface DocumentoLegalRepositoryInterface
{
    /**
     * Versão em vigor de cada tipo: a publicada mais recente (publicado_em no passado).
     *
     * @return Collection<int, DocumentoLegal>
     */
    public function vigentes(): Collection;

    public function vigente(TipoDocumentoLegal $tipo): ?DocumentoLegal;

    /**
     * IDs dos documentos que o usuário já aceitou.
     *
     * @return list<int>
     */
    public function aceitosPor(User $user): array;

    public function registrarAceite(User $user, DocumentoLegal $documento, ?string $ip): void;
}
