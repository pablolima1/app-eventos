<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\AuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Barra quem foi suspenso ou banido depois de já ter um token.
 */
final class EnsureContaAtiva
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User) {
            $this->authService->garantirContaAtiva($user);
        }

        return $next($request);
    }
}
