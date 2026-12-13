<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\CidadeFormData;
use App\Enums\Uf;
use App\Models\Cidade;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validação de criação e edição de cidades. A autorização fica na CidadePolicy.
 */
final class CidadeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['ativa' => $this->boolean('ativa')]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $cidade = $this->route('cidade');

        return [
            'nome' => [
                'required', 'string', 'max:100',
                Rule::unique('cidades', 'nome')
                    ->where('uf', $this->string('uf')->toString())
                    ->ignore($cidade instanceof Cidade ? $cidade->id : null),
            ],
            'uf' => ['required', Rule::enum(Uf::class)],
            'latitude' => ['required', 'numeric', 'between:-34,6'],
            'longitude' => ['required', 'numeric', 'between:-74,-28'],
            'raio_km' => ['required', 'integer', 'min:1', 'max:200'],
            'ativa' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nome.unique' => 'Já existe uma cidade com este nome nesta UF.',
            'latitude.between' => 'As coordenadas precisam ficar no Brasil.',
            'longitude.between' => 'As coordenadas precisam ficar no Brasil.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['uf' => 'UF', 'raio_km' => 'raio'];
    }

    public function toData(): CidadeFormData
    {
        return CidadeFormData::from($this->validated());
    }
}
