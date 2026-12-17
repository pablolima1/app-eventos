<?php

namespace App\Models;

use App\Casts\DigitsOnlyCast;
use App\Enums\Genero;
use App\Enums\PapelUsuario;
use App\Enums\StatusUsuario;
use App\Enums\Visibilidade;
use App\Support\Imagem;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id
 * @property string $public_id
 * @property string $name
 * @property string|null $email
 * @property Carbon|null $email_verified_at
 * @property string|null $password
 * @property string|null $telefone
 * @property CarbonImmutable|null $telefone_verificado_em
 * @property CarbonImmutable|null $data_nascimento Nunca sai pela API
 * @property Genero|null $genero
 * @property string|null $instagram
 * @property string|null $bio
 * @property string|null $avatar_path
 * @property int|null $cidade_id
 * @property Visibilidade $visibilidade_padrao
 * @property PapelUsuario $papel
 * @property StatusUsuario $status
 * @property CarbonImmutable|null $suspenso_ate
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable([
    'name', 'email', 'password', 'telefone', 'data_nascimento', 'genero', 'instagram', 'bio', 'avatar_path',
    'cidade_id', 'visibilidade_padrao',
])]
#[Hidden([
    'password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'telefone', 'data_nascimento',
])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasUlids, Notifiable, PasskeyAuthenticatable, SoftDeletes, TwoFactorAuthenticatable;

    /**
     * Papel e status ficam fora do Fillable: só a moderação altera.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'visibilidade_padrao' => 'anonima',
        'papel' => 'usuario',
        'status' => 'ativo',
    ];

    /**
     * O ULID é gerado só para o public_id: a chave primária continua sendo o id inteiro.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'telefone' => DigitsOnlyCast::class,
            'telefone_verificado_em' => 'datetime',
            'data_nascimento' => 'date',
            'genero' => Genero::class,
            'visibilidade_padrao' => Visibilidade::class,
            'papel' => PapelUsuario::class,
            'status' => StatusUsuario::class,
            'suspenso_ate' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Cidade, $this>
     */
    public function cidade(): BelongsTo
    {
        return $this->belongsTo(Cidade::class);
    }

    /**
     * @return HasMany<ContaSocial, $this>
     */
    public function contasSociais(): HasMany
    {
        return $this->hasMany(ContaSocial::class);
    }

    /**
     * @return HasMany<Presenca, $this>
     */
    public function presencas(): HasMany
    {
        return $this->hasMany(Presenca::class);
    }

    /**
     * Pessoas que este usuário segue.
     *
     * @return BelongsToMany<User, $this>
     */
    public function seguindo(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'seguidores', 'seguidor_id', 'seguido_id');
    }

    /**
     * Pessoas que seguem este usuário.
     *
     * @return BelongsToMany<User, $this>
     */
    public function seguidores(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'seguidores', 'seguido_id', 'seguidor_id');
    }

    /**
     * @return BelongsToMany<Local, $this>
     */
    public function locaisSeguidos(): BelongsToMany
    {
        return $this->belongsToMany(Local::class, 'locais_seguidos');
    }

    /**
     * Usuários que este usuário bloqueou. O bloqueio vale nos dois sentidos nas consultas.
     *
     * @return BelongsToMany<User, $this>
     */
    public function bloqueados(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'bloqueios', 'bloqueador_id', 'bloqueado_id');
    }

    /**
     * @return HasMany<Consentimento, $this>
     */
    public function consentimentos(): HasMany
    {
        return $this->hasMany(Consentimento::class);
    }

    /**
     * Endereço público da foto de perfil (WebP quadrado no disco `public`).
     */
    public function avatarUrl(): ?string
    {
        return $this->avatar_path !== null ? Storage::disk(Imagem::DISCO)->url($this->avatar_path) : null;
    }
}
