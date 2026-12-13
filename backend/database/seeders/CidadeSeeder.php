<?php

namespace Database\Seeders;

use App\Enums\Uf;
use App\Models\Cidade;
use App\Support\Coordenadas;
use Illuminate\Database\Seeder;

/**
 * Cidades da fase piloto. Idempotente: pode rodar em produção.
 */
class CidadeSeeder extends Seeder
{
    public function run(): void
    {
        $cidades = [
            ['nome' => 'Pedro Leopoldo', 'slug' => 'pedro-leopoldo', 'latitude' => -19.6181, 'longitude' => -44.0431],
            ['nome' => 'Lagoa Santa', 'slug' => 'lagoa-santa', 'latitude' => -19.6272, 'longitude' => -43.8933],
            ['nome' => 'Matozinhos', 'slug' => 'matozinhos', 'latitude' => -19.5575, 'longitude' => -44.0814],
            ['nome' => 'Confins', 'slug' => 'confins', 'latitude' => -19.6283, 'longitude' => -43.9931],
        ];

        foreach ($cidades as $cidade) {
            Cidade::query()->updateOrCreate(['slug' => $cidade['slug']], [
                'nome' => $cidade['nome'],
                'uf' => Uf::MG,
                'localizacao' => new Coordenadas($cidade['latitude'], $cidade['longitude']),
                'raio_km' => 25,
                'ativa' => true,
            ]);
        }
    }
}
