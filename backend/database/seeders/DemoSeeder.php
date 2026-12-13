<?php

namespace Database\Seeders;

use App\Enums\Visibilidade;
use App\Models\Atracao;
use App\Models\Categoria;
use App\Models\Cidade;
use App\Models\Evento;
use App\Models\Local;
use App\Models\Presenca;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Dados fictícios para desenvolvimento: locais, atrações, eventos e presenças nas cidades piloto.
 * Só roda no ambiente local (veja DatabaseSeeder).
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $categorias = Categoria::query()->get();
        $atracoes = Atracao::factory()->count(15)->create();
        $usuarios = User::factory()->count(40)->create();

        Cidade::query()->get()->each(function (Cidade $cidade) use ($categorias, $atracoes, $usuarios): void {
            $locais = Local::factory()->count(3)->for($cidade)->create();

            $locais->each(function (Local $local) use ($categorias, $atracoes, $usuarios): void {
                $eventos = Evento::factory()->count(2)->for($local)->create(['cidade_id' => $local->cidade_id])
                    ->push(Evento::factory()->hoje()->for($local)->create(['cidade_id' => $local->cidade_id]))
                    ->push(Evento::factory()->passado()->for($local)->create(['cidade_id' => $local->cidade_id]));

                $eventos->each(function (Evento $evento) use ($categorias, $atracoes, $usuarios): void {
                    $evento->categorias()->attach($categorias->random(fake()->numberBetween(1, 2)));

                    foreach ($atracoes->random(fake()->numberBetween(1, 3))->values() as $ordem => $atracao) {
                        $evento->atracoes()->attach($atracao, ['ordem' => $ordem]);
                    }

                    $usuarios->random(fake()->numberBetween(0, 25))->each(
                        function (User $user) use ($evento): void {
                            Presenca::factory()
                                ->for($evento)
                                ->for($user)
                                ->visivelPara(collect(Visibilidade::cases())->random())
                                ->create([
                                    'genero' => $user->genero,
                                    'idade' => (int) $user->data_nascimento?->age,
                                ]);
                        },
                    );
                });
            });
        });
    }
}
