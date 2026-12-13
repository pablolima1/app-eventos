<?php

use App\Enums\Genero;
use App\Jobs\RecalcularTermometro;
use App\Models\Evento;
use App\Models\Local;
use App\Models\User;
use App\Services\TermometroService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Carbon::setTestNow('2027-01-13 15:00:00');
});

function eventoNoLocal(Local $local, string $iniciaEm, array $atributos = []): Evento
{
    return Evento::factory()->for($local)->create([
        'cidade_id' => $local->cidade_id,
        'inicia_em' => $iniciaEm,
        'termina_em' => null,
        ...$atributos,
    ]);
}

it('usa o histórico do próprio local, sem rascunhos, eventos antigos ou futuros', function () {
    $local = Local::factory()->create();

    // Histórico válido: média de 5 presenças (4 + 2 talvez) e 40 visualizações.
    eventoNoLocal($local, '2027-01-06 21:00', ['total_vou' => 4, 'total_talvez' => 2, 'total_visualizacoes' => 40]);
    eventoNoLocal($local, '2026-12-30 21:00', ['total_vou' => 5, 'total_talvez' => 0, 'total_visualizacoes' => 40]);

    // Ficam de fora.
    eventoNoLocal($local, '2027-01-01 21:00', ['total_vou' => 500, 'total_visualizacoes' => 5000])->forceFill(['status' => 'rascunho'])->save();
    eventoNoLocal($local, '2025-06-01 21:00', ['total_vou' => 500, 'total_visualizacoes' => 5000]);
    eventoNoLocal($local, '2027-02-01 21:00', ['total_vou' => 500, 'total_visualizacoes' => 5000]);

    $evento = eventoNoLocal($local, '2027-01-14 21:00', ['total_vou' => 10, 'total_talvez' => 0, 'total_visualizacoes' => 80]);

    $nota = app(TermometroService::class)->recalcular($evento);

    // Local: (10 + 3×15) / 5 = 11 presenças e (80 + 3×80) / 5 = 64 visualizações de média.
    // Cidade (só os 2 eventos válidos): igual ao local, então o histórico dá 0,5.
    // 10 / 22 × 50 + 80 / 128 × 25 + 0,5 × 25 = 22,7 + 15,6 + 12,5 = 50,8
    expect($nota)->toBe(51)
        ->and($evento->fresh()?->termometro)->toBe(51);
});

it('fica vazio quando o evento ainda não tem sinais', function () {
    $evento = eventoNoLocal(Local::factory()->create(), '2027-01-14 21:00', ['termometro' => 80]);

    expect(app(TermometroService::class)->recalcular($evento))->toBeNull()
        ->and($evento->fresh()?->termometro)->toBeNull();
});

it('recalcula o termômetro ao confirmar e ao desfazer presença', function () {
    $evento = eventoNoLocal(Local::factory()->create(), '2027-01-14 21:00', ['total_visualizacoes' => 20]);
    Sanctum::actingAs(User::factory()->create(['data_nascimento' => '2000-05-20', 'genero' => Genero::Mulher]));

    $this->putJson(route('api.v1.eventos.presenca.update', $evento->slug), ['status' => 'vou'])->assertOk();
    $comPresenca = $evento->fresh()?->termometro;

    $this->deleteJson(route('api.v1.eventos.presenca.destroy', $evento->slug))->assertNoContent();

    expect($comPresenca)->toBeInt()
        ->and($evento->fresh()?->termometro)->toBeLessThan($comPresenca);
});

it('agenda de hora em hora só os eventos das próximas 24 horas, e todos com --todos', function () {
    Queue::fake();
    $local = Local::factory()->create();
    $acontecendo = eventoNoLocal($local, '2027-01-13 12:00');
    $amanha = eventoNoLocal($local, '2027-01-14 10:00');
    $semanaQueVem = eventoNoLocal($local, '2027-01-20 21:00');
    eventoNoLocal($local, '2027-01-12 08:00'); // já terminou
    eventoNoLocal($local, '2027-01-14 09:00')->forceFill(['status' => 'cancelado'])->save();

    $this->artisan('eventos:termometro')->expectsOutputToContain('2 evento(s)')->assertSuccessful();
    Queue::assertPushed(RecalcularTermometro::class, 2);
    Queue::assertPushed(RecalcularTermometro::class, fn (RecalcularTermometro $job) => $job->eventoId === $acontecendo->id);
    Queue::assertPushed(RecalcularTermometro::class, fn (RecalcularTermometro $job) => $job->eventoId === $amanha->id);

    Queue::fake();
    $this->artisan('eventos:termometro --todos')->assertSuccessful();
    Queue::assertPushed(RecalcularTermometro::class, 3);
    Queue::assertPushed(RecalcularTermometro::class, fn (RecalcularTermometro $job) => $job->eventoId === $semanaQueVem->id);
});
