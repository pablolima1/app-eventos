<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\AtracaoFormData;
use App\Enums\TipoAtracao;
use App\Support\Instagram;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validação de criação e edição de atrações. A autorização fica na AtracaoPolicy.
 */
final class AtracaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'instagram' => Instagram::normalizar($this->string('instagram')->toString()),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255'],
            'tipo' => ['required', Rule::enum(TipoAtracao::class)],
            'instagram' => ['nullable', 'string', 'max:30', 'regex:/^[a-z0-9._]+$/'],
        ];
    }

    public function toData(): AtracaoFormData
    {
        return AtracaoFormData::from($this->validated());
    }
}
