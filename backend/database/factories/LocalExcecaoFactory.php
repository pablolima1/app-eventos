<?php

namespace Database\Factories;

use App\Models\Local;
use App\Models\LocalExcecao;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LocalExcecao>
 */
class LocalExcecaoFactory extends Factory
{
    /**
     * Fechado no dia.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'local_id' => Local::factory(),
            'data' => now()->addDay()->toDateString(),
            'abre' => null,
            'fecha' => null,
            'motivo' => 'Feriado',
        ];
    }

    public function horarioEspecial(string $abre, string $fecha): static
    {
        return $this->state(['abre' => $abre, 'fecha' => $fecha]);
    }
}
