<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Data\PresencaFormData;
use App\Enums\StatusPresenca;
use App\Enums\Visibilidade;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class PresencaRequest extends FormRequest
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
            'status' => ['required', Rule::enum(StatusPresenca::class)],
            'visibilidade' => ['nullable', Rule::enum(Visibilidade::class)],
        ];
    }

    public function toData(): PresencaFormData
    {
        return new PresencaFormData(
            status: $this->enum('status', StatusPresenca::class) ?? StatusPresenca::Vou,
            visibilidade: $this->enum('visibilidade', Visibilidade::class),
        );
    }
}
