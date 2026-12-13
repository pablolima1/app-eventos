<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Sem login, o app manda um identificador aleatório (UUID) que gera e guarda no aparelho.
 */
final class VisualizacaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'dispositivo' => [$this->user('sanctum') === null ? 'required' : 'nullable', 'uuid'],
        ];
    }

    public function dispositivo(): ?string
    {
        return $this->filled('dispositivo') ? $this->string('dispositivo')->lower()->toString() : null;
    }
}
