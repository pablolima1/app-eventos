<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProvedorSocial;
use Carbon\CarbonImmutable;
use Database\Factories\ContaSocialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Conta de login social (Google, Apple) vinculada a um usuário.
 *
 * @property int $id
 * @property int $user_id
 * @property ProvedorSocial $provedor
 * @property string $provedor_id
 * @property string|null $email
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['user_id', 'provedor', 'provedor_id', 'email'])]
final class ContaSocial extends Model
{
    /** @use HasFactory<ContaSocialFactory> */
    use HasFactory;

    protected $table = 'contas_sociais';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'provedor' => ProvedorSocial::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
