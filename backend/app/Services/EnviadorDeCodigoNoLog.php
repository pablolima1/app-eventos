<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\Contracts\EnviadorDeCodigo;
use Illuminate\Support\Facades\Log;

/**
 * Provisório: escreve o código no log em vez de enviar. Trocar por um provedor de SMS/WhatsApp
 * antes do lançamento.
 */
final class EnviadorDeCodigoNoLog implements EnviadorDeCodigo
{
    public function enviar(string $telefone, string $codigo): void
    {
        Log::info("Código de login para {$telefone}: {$codigo}");
    }
}
