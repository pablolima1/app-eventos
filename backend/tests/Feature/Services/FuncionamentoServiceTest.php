<?php

use App\Enums\StatusEvento;
use App\Enums\TipoEvento;
use App\Models\Evento;
use App\Models\Local;
use App\Models\LocalExcecao;
use App\Models\LocalHorario;
use App\Models\Presenca;
use App\Models\User;
use App\Services\FuncionamentoService;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2027-01-15 20:00:00'); // sexta-feira, 20h
    $this->servico = app(FuncionamentoService::class);
});

/**
 * @return list<string> "Y-m-d H:i → H:i" das noites do local, em ordem
 */
function noitesDe(Local $local, ?StatusEvento $status = StatusEvento::Publicado): array
{
    return Evento::query()
        ->where('local_id', $local->id)
        ->where('tipo', TipoEvento::Funcionamento)
        ->when($status, fn ($query) => $query->where('status', $status))
        ->orderBy('inicia_em')
        ->get()
        ->map(fn (Evento $e): string => $e->inicia_em->format('Y-m-d H:i').' → '.$e->termina_em?->format('H:i'))
        ->all();
}

function comHorario(array $horarios): Local
{
    $local = Local::factory()->create(['nome' => 'Bar do Zé']);

    foreach ($horarios as [$dia, $abre, $fecha]) {
        LocalHorario::factory()->for($local)->create(['dia_semana' => $dia, 'abre' => $abre, 'fecha' => $fecha]);
    }

    return $local;
}

it('gera uma noite por abertura nos próximos 14 dias, começando pela que está acontecendo', function () {
    $local = comHorario([[5, '18:00', '02:00']]);

    $this->servico->sincronizar($local);

    expect(noitesDe($local))->toBe([
        '2027-01-15 18:00 → 02:00',
        '2027-01-22 18:00 → 02:00',
        '2027-01-29 18:00 → 02:00',
    ]);

    $noite = Evento::query()->where('tipo', TipoEvento::Funcionamento)->orderBy('inicia_em')->firstOrFail();
    expect($noite->titulo)->toBe('Bar do Zé')
        ->and($noite->slug)->toBe('bar-do-ze-15-01')
        ->and($noite->cidade_id)->toBe($local->cidade_id)
        ->and($noite->status)->toBe(StatusEvento::Publicado);
});

it('não duplica ao sincronizar de novo', function () {
    $local = comHorario([[5, '18:00', '02:00']]);

    $this->servico->sincronizar($local);
    $this->servico->sincronizar($local);

    expect(Evento::query()->count())->toBe(3);
});

it('acerta o fechamento e tira as noites que saíram do horário', function () {
    $local = comHorario([[5, '18:00', '02:00'], [6, '18:00', '02:00']]);
    $this->servico->sincronizar($local);

    $local->horarios()->where('dia_semana', 6)->delete();
    $local->horarios()->update(['fecha' => '03:00']);
    $this->servico->sincronizar($local);

    expect(noitesDe($local, null))->toBe([
        '2027-01-15 18:00 → 03:00',
        '2027-01-22 18:00 → 03:00',
        '2027-01-29 18:00 → 03:00',
    ]);
});

it('cancela (em vez de apagar) a noite que saiu do horário e já tinha presença', function () {
    $local = comHorario([[6, '18:00', '23:00']]);
    $this->servico->sincronizar($local);
    $sabado = Evento::query()->where('tipo', TipoEvento::Funcionamento)->orderBy('inicia_em')->firstOrFail();
    Presenca::factory()->for($sabado)->for(User::factory())->create();

    $local->horarios()->delete();
    $this->servico->sincronizar($local);

    expect($sabado->fresh()?->status)->toBe(StatusEvento::Cancelado)
        ->and(Evento::query()->count())->toBe(1);
});

it('evento especial no horário substitui a noite e herda as presenças dela', function () {
    $local = comHorario([[5, '18:00', '02:00']]);
    $this->servico->sincronizar($local);
    $noite = Evento::query()->where('tipo', TipoEvento::Funcionamento)->orderBy('inicia_em')->firstOrFail();
    [$ana, $bia] = User::factory()->count(2)->create()->all();
    Presenca::factory()->for($noite)->for($ana)->create();
    Presenca::factory()->for($noite)->for($bia)->create();

    $show = Evento::factory()->for($local)->create([
        'cidade_id' => $local->cidade_id,
        'inicia_em' => '2027-01-15 22:00:00',
        'termina_em' => '2027-01-16 02:00:00',
    ]);
    Presenca::factory()->for($show)->for($bia)->create();
    $this->servico->sincronizar($local);

    expect(Evento::query()->whereKey($noite->id)->exists())->toBeFalse()
        ->and($show->presencas()->pluck('user_id')->sort()->values()->all())->toBe([$ana->id, $bia->id])
        ->and($show->fresh()?->total_vou + $show->fresh()?->total_talvez)->toBe(2)
        ->and(noitesDe($local))->toBe(['2027-01-22 18:00 → 02:00', '2027-01-29 18:00 → 02:00']);
});

it('a noite volta quando o evento especial é excluído pelo painel', function () {
    $local = comHorario([[5, '18:00', '02:00']]);
    $show = Evento::factory()->for($local)->create([
        'cidade_id' => $local->cidade_id,
        'inicia_em' => '2027-01-22 22:00:00',
        'termina_em' => '2027-01-23 02:00:00',
    ]);
    $this->servico->sincronizar($local);
    expect(noitesDe($local))->not->toContain('2027-01-22 18:00 → 02:00');

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('eventos.destroy', $show));

    expect(noitesDe($local))->toContain('2027-01-22 18:00 → 02:00');
});

it('salvar o horário no painel já gera as noites', function () {
    $local = Local::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('locais.update', $local), [
            'cidade_id' => $local->cidade_id,
            'nome' => $local->nome,
            'latitude' => -19.6181,
            'longitude' => -44.0431,
            'horarios' => [['dia_semana' => 5, 'abre' => '18:00', 'fecha' => '23:00']],
        ])
        ->assertSessionHasNoErrors();

    expect(noitesDe($local))->toHaveCount(3);
});

it('o comando diário renova as noites e limpa as de quem tirou o horário', function () {
    $comHorario = comHorario([[5, '18:00', '23:00']]);
    $semHorario = comHorario([[6, '18:00', '23:00']]);
    $this->servico->sincronizar($semHorario);
    $semHorario->horarios()->delete();

    $this->artisan('eventos:funcionamento')->assertSuccessful();

    expect(noitesDe($comHorario))->toHaveCount(3)
        ->and(noitesDe($semHorario, null))->toBe([]);
});

it('a noite não aparece nem pode ser editada no painel', function () {
    $local = comHorario([[5, '18:00', '23:00']]);
    $this->servico->sincronizar($local);
    $noite = Evento::query()->where('tipo', TipoEvento::Funcionamento)->firstOrFail();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('eventos.index'))
        ->assertInertia(fn ($page) => $page->has('eventos.data', 0));

    $this->actingAs($admin)->get(route('eventos.edit', $noite))->assertForbidden();
    $this->actingAs($admin)->delete(route('eventos.destroy', $noite))->assertForbidden();
});

it('excluir o local tira as noites e não é barrado por elas', function () {
    $local = comHorario([[5, '18:00', '23:00']]);
    $this->servico->sincronizar($local);

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('locais.destroy', $local))
        ->assertSessionHasNoErrors();

    expect($local->fresh()?->trashed())->toBeTrue()
        ->and(noitesDe($local, null))->toBe([]);
});

describe('exceções', function () {
    it('fechado no dia tira a noite (ou cancela, se já tinha presença)', function () {
        $local = comHorario([[5, '18:00', '02:00']]);
        $this->servico->sincronizar($local);
        Presenca::factory()->for(Evento::query()->where('inicia_em', '2027-01-15 18:00')->sole())->create();
        LocalExcecao::factory()->for($local)->create(['data' => '2027-01-15']);
        LocalExcecao::factory()->for($local)->create(['data' => '2027-01-22']);

        $this->servico->sincronizar($local);

        expect(noitesDe($local))->toBe(['2027-01-29 18:00 → 02:00'])
            ->and(noitesDe($local, StatusEvento::Cancelado))->toBe(['2027-01-15 18:00 → 02:00']);
    });

    it('horário especial ajusta a noite do dia e mantém as presenças', function () {
        $local = comHorario([[5, '18:00', '02:00']]);
        $this->servico->sincronizar($local);
        $noite = Evento::query()->where('inicia_em', '2027-01-22 18:00')->sole();
        Presenca::factory()->for($noite)->create();
        LocalExcecao::factory()->for($local)->horarioEspecial('12:00', '17:00')->create(['data' => '2027-01-22']);

        $this->servico->sincronizar($local);

        expect(noitesDe($local))->toBe(['2027-01-15 18:00 → 02:00', '2027-01-22 12:00 → 17:00', '2027-01-29 18:00 → 02:00'])
            ->and($noite->fresh()?->inicia_em->format('Y-m-d H:i'))->toBe('2027-01-22 12:00')
            ->and($noite->presencas()->count())->toBe(1);
    });

    it('horário especial abre o local num dia sem horário na semana', function () {
        $local = Local::factory()->create();
        LocalExcecao::factory()->for($local)->horarioEspecial('10:00', '15:00')->create(['data' => '2027-01-18']);

        $this->servico->sincronizarTodos();

        expect(noitesDe($local))->toBe(['2027-01-18 10:00 → 15:00']);
    });
});
