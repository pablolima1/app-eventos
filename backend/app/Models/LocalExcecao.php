<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\LocalExcecaoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Exceção ao horário da semana num dia: fechado (`abre` null) ou um horário especial, como num
 * feriado. Vale para o dia em que abriria; fechar depois da meia-noite conta no mesmo dia.
 *
 * @property int $id
 * @property int $local_id
 * @property CarbonImmutable $data
 * @property string|null $abre HH:MM:SS
 * @property string|null $fecha HH:MM:SS
 * @property string|null $motivo
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Local $local
 */
#[Fillable(['local_id', 'data', 'abre', 'fecha', 'motivo'])]
final class LocalExcecao extends Model
{
    /** @use HasFactory<LocalExcecaoFactory> */
    use HasFactory;

    protected $table = 'local_excecoes';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'immutable_date',
        ];
    }

    public function fechado(): bool
    {
        return $this->abre === null || $this->fecha === null;
    }

    /**
     * @return BelongsTo<Local, $this>
     */
    public function local(): BelongsTo
    {
        return $this->belongsTo(Local::class);
    }
}
