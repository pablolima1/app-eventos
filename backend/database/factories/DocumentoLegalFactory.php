<?php

namespace Database\Factories;

use App\Enums\TipoDocumentoLegal;
use App\Models\DocumentoLegal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentoLegal>
 */
class DocumentoLegalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tipo' => TipoDocumentoLegal::TermosUso,
            'versao' => fake()->unique()->numerify('#.#.#'),
            'conteudo' => fake()->paragraphs(3, true),
            'publicado_em' => now(),
        ];
    }

    public function privacidade(): static
    {
        return $this->state(['tipo' => TipoDocumentoLegal::Privacidade]);
    }
}
