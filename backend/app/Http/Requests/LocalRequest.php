<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\LocalFormData;
use App\Rules\Cep;
use App\Rules\Telefone;
use App\Support\Instagram;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validação de criação e edição de locais. A autorização fica na LocalPolicy.
 */
final class LocalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Remove máscaras e aceita o Instagram como "@usuario" ou link do perfil.
     */
    protected function prepareForValidation(): void
    {
        $digits = fn (string $key): ?string => $this->filled($key)
            ? (string) preg_replace('/\D/', '', $this->string($key)->toString())
            : null;

        $this->merge([
            'cep' => $digits('cep'),
            'telefone' => $digits('telefone'),
            'instagram' => Instagram::normalizar($this->string('instagram')->toString()),
            'parceiro' => $this->boolean('parceiro'),
            'verificado' => $this->boolean('verificado'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'cidade_id' => ['required', 'integer', 'exists:cidades,id'],
            'nome' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:2000'],
            'cep' => ['nullable', 'string', new Cep],
            'logradouro' => ['nullable', 'string', 'max:255'],
            'numero' => ['nullable', 'string', 'max:20'],
            'bairro' => ['nullable', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'instagram' => ['nullable', 'string', 'max:30', 'regex:/^[a-z0-9._]+$/'],
            'telefone' => ['nullable', 'string', new Telefone],
            'parceiro' => ['boolean'],
            'verificado' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'cidade_id' => 'cidade',
            'cep' => 'CEP',
            'numero' => 'número',
            'descricao' => 'descrição',
        ];
    }

    public function toData(): LocalFormData
    {
        return LocalFormData::from($this->validated());
    }
}
