<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\AtracaoFiltrosData;
use App\Enums\TipoAtracao;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros da listagem de atrações (query string).
 */
final class ListAtracoesRequest extends FormRequest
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
            'busca' => ['nullable', 'string', 'max:100'],
            'tipo' => ['nullable', Rule::enum(TipoAtracao::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toData(): AtracaoFiltrosData
    {
        return new AtracaoFiltrosData(
            busca: $this->filled('busca') ? $this->string('busca')->trim()->toString() : null,
            tipo: $this->enum('tipo', TipoAtracao::class),
        );
    }
}
