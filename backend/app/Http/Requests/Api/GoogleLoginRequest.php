<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class GoogleLoginRequest extends FormRequest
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
            'id_token' => ['required', 'string', 'max:4096'],
            'dispositivo' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function dispositivo(): string
    {
        return $this->filled('dispositivo') ? $this->string('dispositivo')->toString() : 'app';
    }
}
