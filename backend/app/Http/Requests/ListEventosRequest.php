<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\EventoFiltrosData;
use App\Enums\EventoPeriodo;
use App\Enums\StatusEvento;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros da listagem de eventos (query string).
 */
final class ListEventosRequest extends FormRequest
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
            'status' => ['nullable', Rule::enum(StatusEvento::class)],
            'periodo' => ['nullable', Rule::enum(EventoPeriodo::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toData(): EventoFiltrosData
    {
        return new EventoFiltrosData(
            busca: $this->filled('busca') ? $this->string('busca')->trim()->toString() : null,
            cidade_id: $this->filled('cidade_id') ? $this->integer('cidade_id') : null,
            status: $this->enum('status', StatusEvento::class),
            periodo: $this->enum('periodo', EventoPeriodo::class) ?? EventoPeriodo::Proximos,
        );
    }
}
