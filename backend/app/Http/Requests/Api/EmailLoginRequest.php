<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Pedido de código (só `email`) e confirmação (`email` + `codigo`) no login por e-mail.
 */
final class EmailLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim($this->string('email')->toString()))]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $confirmacao = $this->routeIs('api.v1.auth.email.entrar');

        return [
            'email' => ['required', 'string', 'max:255', 'email:strict'],
            'codigo' => $confirmacao ? ['required', 'digits:6'] : ['prohibited'],
            'dispositivo' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['email.email' => 'Informe um e-mail válido.'];
    }

    public function email(): string
    {
        return $this->string('email')->toString();
    }

    public function dispositivo(): string
    {
        return $this->filled('dispositivo') ? $this->string('dispositivo')->toString() : 'app';
    }
}
