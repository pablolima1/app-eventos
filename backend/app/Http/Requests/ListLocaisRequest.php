<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\LocalFiltrosData;
use App\Enums\LocalOrdenacao;
use App\Enums\SortDirection;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros da listagem de locais (query string).
 */
final class ListLocaisRequest extends FormRequest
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
            'cidade_id' => ['nullable', 'integer'],
            'ordenar' => ['nullable', Rule::enum(LocalOrdenacao::class)],
            'direcao' => ['nullable', Rule::enum(SortDirection::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toData(): LocalFiltrosData
    {
        return new LocalFiltrosData(
            busca: $this->filled('busca') ? $this->string('busca')->trim()->toString() : null,
            cidade_id: $this->filled('cidade_id') ? $this->integer('cidade_id') : null,
            ordenar: $this->enum('ordenar', LocalOrdenacao::class) ?? LocalOrdenacao::Nome,
            direcao: $this->enum('direcao', SortDirection::class) ?? SortDirection::Asc,
        );
    }
}
