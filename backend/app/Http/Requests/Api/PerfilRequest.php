<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Data\PerfilFormData;
use App\Enums\Genero;
use App\Enums\Visibilidade;
use App\Support\Instagram;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PATCH /api/v1/eu: só os campos enviados são alterados.
 */
final class PerfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('instagram')) {
            $this->merge(['instagram' => Instagram::normalizar($this->string('instagram')->toString())]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $idadeMinima = config()->integer('eventos.idade_minima');

        return [
            'nome' => ['sometimes', 'required', 'string', 'min:2', 'max:80'],
            'data_nascimento' => [
                'sometimes', 'required', 'date_format:Y-m-d',
                'before_or_equal:'.now()->subYears($idadeMinima)->toDateString(),
                'after:'.now()->subYears(110)->toDateString(),
            ],
            'genero' => ['sometimes', 'required', Rule::enum(Genero::class)],
            'instagram' => ['sometimes', 'nullable', 'string', 'max:30', 'regex:/^[a-z0-9._]+$/'],
            'bio' => ['sometimes', 'nullable', 'string', 'max:160'],
            'cidade' => ['sometimes', 'nullable', 'string', Rule::exists('cidades', 'slug')->where('ativa', true)],
            'visibilidade_padrao' => ['sometimes', 'required', Rule::enum(Visibilidade::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'data_nascimento.before_or_equal' => 'O app é para maiores de '.config()->integer('eventos.idade_minima').' anos.',
        ];
    }

    public function toData(): PerfilFormData
    {
        return PerfilFormData::from($this->validated());
    }
}
