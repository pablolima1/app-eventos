<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\UsuarioResumoData;
use App\Enums\PapelUsuario;
use App\Enums\StatusUsuario;
use App\Http\Requests\ListUsuariosRequest;
use App\Models\User;
use App\Services\UsuarioService;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\LaravelData\PaginatedDataCollection;

/**
 * Contas cadastradas no app (só consulta).
 */
final class UsuarioController extends Controller
{
    public function __construct(
        private readonly UsuarioService $usuarioService,
    ) {}

    public function index(ListUsuariosRequest $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $filtros = $request->toData();

        return Inertia::render('usuarios/index', [
            'usuarios' => UsuarioResumoData::collect($this->usuarioService->listar($filtros), PaginatedDataCollection::class),
            'filtros' => $filtros,
            'statusOptions' => StatusUsuario::options(),
            'papelOptions' => PapelUsuario::options(),
        ]);
    }
}
