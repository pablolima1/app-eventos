<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Support\Telefone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Pedido de código (só `telefone`) e confirmação (`telefone` + `codigo`) no login por telefone.
 */
final class TelefoneLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $digitos = Telefone::clean($this->string('telefone')->toString());

        // Aceita o número com o 55 do Brasil na frente.
        if (strlen($digitos) === 13 && str_starts_with($digitos, '55')) {
            $digitos = substr($digitos, 2);
        }

        $this->merge(['telefone' => $digitos]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $confirmacao = $this->routeIs('api.v1.auth.telefone.entrar');

        return [
            'telefone' => ['required', 'regex:/^[1-9]{2}9\d{8}$/'],
            'codigo' => $confirmacao ? ['required', 'digits:6'] : ['prohibited'],
            'dispositivo' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['telefone.regex' => 'Informe um celular válido com DDD.'];
    }

    public function telefone(): string
    {
        return $this->string('telefone')->toString();
    }

    public function dispositivo(): string
    {
        return $this->filled('dispositivo') ? $this->string('dispositivo')->toString() : 'app';
    }
}
