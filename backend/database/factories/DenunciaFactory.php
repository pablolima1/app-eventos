<?php

namespace Database\Factories;

use App\Enums\MotivoDenuncia;
use App\Enums\StatusDenuncia;
use App\Models\Denuncia;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Por padrão denuncia um usuário. Use ->for($model, 'denunciavel') para outro alvo.
 *
 * @extends Factory<Denuncia>
 */
class DenunciaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'denunciante_id' => User::factory(),
            'denunciavel_type' => 'user',
            'denunciavel_id' => User::factory(),
            'motivo' => fake()->randomElement(MotivoDenuncia::cases()),
            'descricao' => fake()->optional()->sentence(),
            'status' => StatusDenuncia::Aberta,
        ];
    }

    public function resolvida(): static
    {
        return $this->state([
            'status' => StatusDenuncia::Resolvida,
            'resolvida_por' => User::factory()->moderador(),
            'resolvida_em' => now(),
        ]);
    }
}
