<?php

namespace Database\Factories;

use App\Enums\ProvedorSocial;
use App\Models\ContaSocial;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContaSocial>
 */
class ContaSocialFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'provedor' => ProvedorSocial::Google,
            'provedor_id' => fake()->unique()->numerify('#####################'),
            'email' => fake()->safeEmail(),
        ];
    }
}
