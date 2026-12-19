<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\FuncionamentoService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('eventos:funcionamento')]
#[Description('Gera e acerta as noites de funcionamento dos locais com horário para os próximos dias')]
final class GerarNoitesDeFuncionamento extends Command
{
    public function handle(FuncionamentoService $funcionamento): int
    {
        $total = $funcionamento->sincronizarTodos();

        $this->info("Noites de funcionamento de {$total} local(is) atualizadas.");

        return self::SUCCESS;
    }
}
