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
            // Derivados do nome final: com o nome sorteado, um teste que passa 'nome' herdava o
            // Instagram de outro (ex.: "DJ Sol" com @dj_luana) e a busca achava atrações a mais.
            'slug' => fn (array $atributos): string => Str::slug(self::texto($atributos['nome'])),
            'tipo' => $tipo,
            'instagram' => fn (array $atributos): string => Str::limit(Str::slug(self::texto($atributos['nome']), '_'), 30, ''),
        ];
    }

    private static function texto(mixed $valor): string
    {
        return is_string($valor) ? $valor : '';
    }
}
