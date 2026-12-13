<?php

namespace Database\Factories;

use App\Enums\TipoAcaoModeracao;
use App\Models\AcaoModeracao;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcaoModeracao>
 */
class AcaoModeracaoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'moderador_id' => User::factory()->moderador(),
            'user_id' => User::factory(),
            'acao' => TipoAcaoModeracao::Advertencia,
            'motivo' => fake()->sentence(),
        ];
    }
}
