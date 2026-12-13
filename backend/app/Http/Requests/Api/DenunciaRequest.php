<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Data\DenunciaFormData;
use App\Enums\MotivoDenuncia;
use App\Enums\TipoAlvoDenuncia;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * POST /api/v1/denuncias
 */
final class DenunciaRequest extends FormRequest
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
            'tipo' => ['required', Rule::enum(TipoAlvoDenuncia::class)],
            'alvo' => ['required', 'string', 'max:255'],
            'motivo' => ['required', Rule::enum(MotivoDenuncia::class)],
            // "Outro" precisa de explicação para a moderação conseguir agir.
            'descricao' => ['nullable', 'string', 'max:1000', 'required_if:motivo,'.MotivoDenuncia::Outro->value],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'descricao.required_if' => 'Conte o que aconteceu.',
        ];
    }

    public function toData(): DenunciaFormData
    {
        return DenunciaFormData::from($this->validated());
    }
}
