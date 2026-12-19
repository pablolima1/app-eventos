<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\LocalHorarioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Um intervalo do horário semanal de um local. Fechar à meia-noite ou depois (`fecha` <= `abre`)
 * conta como a mesma noite: sexta das 18h às 2h é um horário de sexta.
 *
 * @property int $id
 * @property int $local_id
 * @property int $dia_semana 0 = domingo ... 6 = sábado
 * @property string $abre HH:MM:SS
 * @property string $fecha HH:MM:SS
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Local $local
 */
#[Fillable(['local_id', 'dia_semana', 'abre', 'fecha'])]
final class LocalHorario extends Model
{
    /** @use HasFactory<LocalHorarioFactory> */
    use HasFactory;

    protected $table = 'local_horarios';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dia_semana' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Local, $this>
     */
    public function local(): BelongsTo
    {
        return $this->belongsTo(Local::class);
    }
}
