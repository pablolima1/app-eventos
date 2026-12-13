<?php

namespace Database\Factories;

use App\Enums\TipoAtracao;
use App\Models\Atracao;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Atracao>
 */
class AtracaoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tipo = fake()->randomElement(TipoAtracao::cases());
        $nome = match ($tipo) {
            TipoAtracao::Dj => 'DJ '.fake()->unique()->firstName(),
            TipoAtracao::Banda => 'Banda '.fake()->unique()->lastName(),
            default => fake()->unique()->name(),
        };

        return [
            'nome' => $nome,
            'slug' => Str::slug($nome),
            'tipo' => $tipo,
            'instagram' => Str::limit(Str::slug($nome, '_'), 30, ''),
        ];
    }
}
