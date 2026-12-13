<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Painel inicial. O acesso já é barrado pelo gate `acessar-painel` no grupo de rotas.
 */
final class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    public function __invoke(): Response
    {
        return Inertia::render('dashboard', [
            'resumo' => $this->dashboardService->resumo(),
        ]);
    }
}
