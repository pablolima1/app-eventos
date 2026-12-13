<?php

namespace Database\Factories;

use App\Models\Cidade;
use App\Models\Local;
use App\Support\Coordenadas;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Local>
 */
class LocalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nome = collect(['Bar', 'Boteco', 'Espaço', 'Casa de Shows', 'Choperia', 'Arena'])->random()
            .' '.fake()->unique()->lastName();

        return [
            'cidade_id' => Cidade::factory(),
            'nome' => $nome,
            'slug' => Str::slug($nome),
            'descricao' => fake()->optional()->sentence(12),
            'cep' => fake()->numerify('33######'),
            'logradouro' => fake()->streetName(),
            'numero' => (string) fake()->buildingNumber(),
            'bairro' => fake()->words(2, true),
            'localizacao' => new Coordenadas(
                latitude: fake()->randomFloat(6, -19.95, -19.50),
                longitude: fake()->randomFloat(6, -44.15, -43.85),
            ),
            'instagram' => Str::limit(Str::slug($nome, '_'), 30, ''),
            'telefone' => '5531'.fake()->numerify('9########'),
            'parceiro' => false,
            'verificado' => false,
        ];
    }

    public function parceiro(): static
    {
        return $this->state(['parceiro' => true, 'verificado' => true]);
    }
}
