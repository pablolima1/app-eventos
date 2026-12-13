<?php

declare(strict_types=1);

namespace App\Services\Contracts;

use App\Services\EnviadorDeCodigoNoLog;
use Illuminate\Container\Attributes\Bind;

/**
 * Envia o código de login por SMS ou WhatsApp. Enquanto não houver provedor contratado,
 * o código vai para o log (storage/logs).
 */
#[Bind(EnviadorDeCodigoNoLog::class)]
interface EnviadorDeCodigo
{
    /**
     * @param  string  $telefone  DDD + número, só dígitos
     */
    public function enviar(string $telefone, string $codigo): void;
}
