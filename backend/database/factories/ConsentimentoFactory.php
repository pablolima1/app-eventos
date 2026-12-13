<?php

namespace Database\Factories;

use App\Models\Consentimento;
use App\Models\DocumentoLegal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Consentimento>
 */
class ConsentimentoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'documento_legal_id' => DocumentoLegal::factory(),
            'aceito_em' => now(),
            'ip' => fake()->ipv4(),
        ];
    }
}
