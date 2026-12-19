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

// Noites de funcionamento dos bares e restaurantes: renova os próximos 14 dias antes do termômetro.
Schedule::command('eventos:funcionamento')->dailyAt('04:00')->withoutOverlapping();

// Termômetro: de hora em hora para os eventos das próximas 24 horas e uma vez por dia para todos
// (as visualizações mudam a nota sem passar pela confirmação de presença).
Schedule::command('eventos:termometro')->hourly()->withoutOverlapping();
Schedule::command('eventos:termometro --todos')->dailyAt('04:30')->withoutOverlapping();

// Limpeza semanal de jobs com falha antigos.
Schedule::command('queue:prune-failed --hours=168')->weekly();
