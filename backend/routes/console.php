<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Agendamentos
|--------------------------------------------------------------------------
|
| Um cron roda `php artisan schedule:run` a cada minuto, e o scheduler
| processa a fila (driver "database") até esvaziá-la. Quando a produção
| tiver um worker persistente (Supervisor/Horizon na VPS), o queue:work
| sai daqui.
|
*/

Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')
    ->everyMinute()
    ->withoutOverlapping(5)
    ->description('Processa a fila (jobs, e-mails em fila)');

// Limpeza semanal de jobs com falha antigos.
Schedule::command('queue:prune-failed --hours=168')->weekly();
