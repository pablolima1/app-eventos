<?php

namespace Database\Factories;

use App\Enums\Uf;
use App\Models\Cidade;
use App\Support\Coordenadas;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Cidade>
 */
class CidadeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nome = fake()->unique()->city();

        return [
            'nome' => $nome,
            'slug' => Str::slug($nome).'-'.fake()->unique()->numberBetween(1, 99999),
            'uf' => Uf::MG,
            // Região metropolitana de Belo Horizonte.
            'localizacao' => new Coordenadas(
                latitude: fake()->randomFloat(6, -19.95, -19.50),
                longitude: fake()->randomFloat(6, -44.15, -43.85),
            ),
            'raio_km' => 25,
            'ativa' => true,
        ];
    }

    public function inativa(): static
    {
        return $this->state(['ativa' => false]);
    }
}
