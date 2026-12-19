<?php

namespace Database\Factories;

use App\Models\Local;
use App\Models\LocalHorario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LocalHorario>
 */
class LocalHorarioFactory extends Factory
{
    /**
     * Noite de sexta, das 18h às 2h.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'local_id' => Local::factory(),
            'dia_semana' => 5,
            'abre' => '18:00:00',
            'fecha' => '02:00:00',
        ];
    }
}
