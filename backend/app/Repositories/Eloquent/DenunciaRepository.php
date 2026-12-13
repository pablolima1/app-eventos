<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\StatusDenuncia;
use App\Models\Denuncia;
use App\Models\User;
use App\Repositories\Contracts\DenunciaRepositoryInterface;
use Illuminate\Database\Eloquent\Model;

final class DenunciaRepository implements DenunciaRepositoryInterface
{
    public function findPendingBy(User $denunciante, Model $alvo): ?Denuncia
    {
        return Denuncia::query()
            ->where('denunciante_id', $denunciante->id)
            ->whereMorphedTo('denunciavel', $alvo)
            ->whereIn('status', [StatusDenuncia::Aberta, StatusDenuncia::EmAnalise])
            ->first();
    }

    public function createFor(User $denunciante, Model $alvo, array $attributes): Denuncia
    {
        $denuncia = new Denuncia($attributes);
        $denuncia->denunciante()->associate($denunciante);
        $denuncia->denunciavel()->associate($alvo);
        $denuncia->save();

        return $denuncia;
    }

    public function update(Denuncia $denuncia, array $attributes): Denuncia
    {
        $denuncia->update($attributes);

        return $denuncia;
    }
}
