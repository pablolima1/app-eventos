<?php

namespace Database\Factories;

use App\Enums\PrecoTipo;
use App\Enums\RelacaoSugestao;
use App\Enums\StatusSugestao;
use App\Models\Cidade;
use App\Models\SugestaoEvento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SugestaoEvento>
 */
class SugestaoEventoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cidade_id' => Cidade::factory(),
            'local_nome' => 'Bar '.fake()->lastName(),
            'titulo' => 'Samba de '.fake()->word(),
            'descricao' => fake()->optional()->paragraph(),
            'inicia_em' => now()->addDays(fake()->numberBetween(2, 20))->setTime(21, 0),
            'preco_tipo' => PrecoTipo::Pago,
            'preco_min' => 2000,
            'link' => 'https://www.instagram.com/p/'.fake()->bothify('???###'),
            'relacao' => RelacaoSugestao::Local,
            'contato_nome' => fake()->name(),
            'contato_telefone' => '319'.fake()->numerify('########'),
            'status' => StatusSugestao::Pendente,
        ];
    }

    public function recusada(): static
    {
        return $this->state([
            'status' => StatusSugestao::Recusada,
            'motivo_recusa' => 'Evento repetido.',
            'analisada_em' => now(),
        ]);
    }
}
