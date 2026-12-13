<?php

namespace Database\Factories;

use App\Enums\Genero;
use App\Enums\StatusPresenca;
use App\Enums\Visibilidade;
use App\Models\Evento;
use App\Models\Presenca;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Presenca>
 */
class PresencaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'evento_id' => Evento::factory(),
            'user_id' => User::factory(),
            'status' => fake()->randomElement([StatusPresenca::Vou, StatusPresenca::Vou, StatusPresenca::Talvez]),
            'visibilidade' => Visibilidade::Anonima,
            'genero' => fake()->randomElement(Genero::cases()),
            'idade' => fake()->numberBetween(18, 60),
        ];
    }

    public function vou(): static
    {
        return $this->state(['status' => StatusPresenca::Vou]);
    }

    public function talvez(): static
    {
        return $this->state(['status' => StatusPresenca::Talvez]);
    }

    public function visivelPara(Visibilidade $visibilidade): static
    {
        return $this->state(['visibilidade' => $visibilidade]);
    }
}
