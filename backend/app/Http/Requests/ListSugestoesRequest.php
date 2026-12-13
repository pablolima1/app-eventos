<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\SugestaoFiltrosData;
use App\Enums\StatusSugestao;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtro da fila de sugestões (query string).
 */
final class ListSugestoesRequest extends FormRequest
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
            'status' => ['nullable', Rule::enum(StatusSugestao::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toData(): SugestaoFiltrosData
    {
        return new SugestaoFiltrosData(
            status: $this->enum('status', StatusSugestao::class) ?? StatusSugestao::Pendente,
        );
    }
}
