<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Data\DenunciaFiltrosData;
use App\Enums\SituacaoDenuncia;
use App\Enums\StatusDenuncia;
use App\Models\AcaoModeracao;
use App\Models\Denuncia;
use App\Models\Evento;
use App\Models\User;
use App\Repositories\Contracts\DenunciaRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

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

    public function paginate(DenunciaFiltrosData $filtros, int $perPage): LengthAwarePaginator
    {
        $pendentes = [StatusDenuncia::Aberta->value, StatusDenuncia::EmAnalise->value];

        return Denuncia::query()
            ->select('denuncias.*')
            ->selectRaw(
                '(SELECT COUNT(*) FROM denuncias outras WHERE outras.denunciavel_type = denuncias.denunciavel_type'
                .' AND outras.denunciavel_id = denuncias.denunciavel_id AND outras.status IN (?, ?)) as pendentes_do_alvo',
                $pendentes,
            )
            ->whereIn('status', $filtros->situacao->status())
            ->when($filtros->tipo, fn (Builder $query, $tipo) => $query->where('denunciavel_type', $tipo->value))
            ->with(['denunciante', 'denunciavel'])
            ->when(
                $filtros->situacao === SituacaoDenuncia::Pendentes,
                fn (Builder $query) => $query->oldest()->oldest('id'),
                fn (Builder $query) => $query->latest()->latest('id'),
            )
            ->paginate($perPage)
            ->withQueryString();
    }

    public function loadForReview(Denuncia $denuncia): Denuncia
    {
        return $denuncia->load([
            'denunciante',
            'denunciavel' => fn (MorphTo $morphTo) => $morphTo->morphWith([Evento::class => ['local']]),
        ]);
    }

    public function otherForSameTarget(Denuncia $denuncia): Collection
    {
        return Denuncia::query()
            ->where('denunciavel_type', $denuncia->denunciavel_type)
            ->where('denunciavel_id', $denuncia->denunciavel_id)
            ->whereKeyNot($denuncia->id)
            ->with(['denunciante', 'denunciavel'])
            ->latest()
            ->latest('id')
            ->get();
    }

    public function historyForTarget(Denuncia $denuncia): Collection
    {
        $denunciasDoAlvo = Denuncia::query()
            ->select('id')
            ->where('denunciavel_type', $denuncia->denunciavel_type)
            ->where('denunciavel_id', $denuncia->denunciavel_id);

        return AcaoModeracao::query()
            ->whereIn('denuncia_id', $denunciasDoAlvo)
            ->when(
                $denuncia->denunciavel_type === 'user',
                fn (Builder $query) => $query->orWhere('user_id', $denuncia->denunciavel_id),
            )
            ->with('moderador')
            ->latest()
            ->latest('id')
            ->get();
    }

    public function closePendingForTarget(Denuncia $denuncia, StatusDenuncia $status, User $moderador): void
    {
        Denuncia::query()
            ->where('denunciavel_type', $denuncia->denunciavel_type)
            ->where('denunciavel_id', $denuncia->denunciavel_id)
            ->whereIn('status', [StatusDenuncia::Aberta, StatusDenuncia::EmAnalise])
            ->update(['status' => $status, 'resolvida_por' => $moderador->id, 'resolvida_em' => now()]);

        $denuncia->refresh();
    }

    public function close(Denuncia $denuncia, StatusDenuncia $status, User $moderador): void
    {
        $denuncia->update(['status' => $status, 'resolvida_por' => $moderador->id, 'resolvida_em' => now()]);
    }

    public function createAction(array $attributes): AcaoModeracao
    {
        return AcaoModeracao::query()->create($attributes);
    }
}
