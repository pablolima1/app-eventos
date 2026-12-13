<?php

namespace Database\Factories;

use App\Enums\FonteEvento;
use App\Enums\PrecoTipo;
use App\Enums\StatusEvento;
use App\Models\Evento;
use App\Models\Local;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Por padrão cria um evento publicado nos próximos 30 dias, na cidade do próprio local.
 *
 * @extends Factory<Evento>
 */
class EventoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $titulo = collect(['Sextou', 'Noite do', 'Festival de', 'Baile do', 'Roda de', 'Arraiá do'])->random()
            .' '.fake()->unique()->word();
        $iniciaEm = CarbonImmutable::instance(fake()->dateTimeBetween('+1 day', '+30 days'))
            ->setTime(fake()->numberBetween(18, 23), 0);
        $pago = fake()->boolean(60);

        return [
            'local_id' => Local::factory(),
            'cidade_id' => fn (array $attributes): int => Local::query()->whereKey($attributes['local_id'])->firstOrFail()->cidade_id,
            'titulo' => $titulo,
            'slug' => Str::slug($titulo).'-'.fake()->unique()->numberBetween(1, 999999),
            'descricao' => fake()->optional()->paragraph(),
            'inicia_em' => $iniciaEm,
            'termina_em' => $iniciaEm->addHours(5),
            'preco_tipo' => $pago ? PrecoTipo::Pago : PrecoTipo::Gratuito,
            'preco_min' => $pago ? fake()->numberBetween(10, 40) * 100 : null,
            'preco_max' => $pago ? fake()->numberBetween(40, 120) * 100 : null,
            'status' => StatusEvento::Publicado,
            'fonte' => FonteEvento::Manual,
            'publicado_em' => now(),
        ];
    }

    public function rascunho(): static
    {
        return $this->state(['status' => StatusEvento::Rascunho, 'publicado_em' => null]);
    }

    public function cancelado(): static
    {
        return $this->state(['status' => StatusEvento::Cancelado]);
    }

    public function gratuito(): static
    {
        return $this->state(['preco_tipo' => PrecoTipo::Gratuito, 'preco_min' => null, 'preco_max' => null]);
    }

    public function hoje(): static
    {
        return $this->state(function (): array {
            $iniciaEm = now()->setTime(21, 0);

            return ['inicia_em' => $iniciaEm, 'termina_em' => $iniciaEm->addHours(5)];
        });
    }

    public function passado(): static
    {
        return $this->state(function (): array {
            $iniciaEm = CarbonImmutable::instance(fake()->dateTimeBetween('-60 days', '-1 day'))->setTime(21, 0);

            return ['inicia_em' => $iniciaEm, 'termina_em' => $iniciaEm->addHours(5)];
        });
    }

    public function emDestaque(): static
    {
        return $this->state(fn (array $attributes): array => ['destaque_ate' => $attributes['inicia_em']]);
    }
}
