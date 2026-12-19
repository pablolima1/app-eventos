<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Data\AgendaFiltrosData;
use App\Enums\PeriodoAgenda;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros de GET /api/v1/eventos.
 */
final class AgendaRequest extends FormRequest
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
            'periodo' => ['nullable', Rule::enum(PeriodoAgenda::class)],
            'cidade' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'raio_km' => ['nullable', 'integer', 'between:1,100'],
            'categoria' => ['nullable', 'string', 'max:255'],
            'gratuito' => ['nullable', 'boolean'],
            'com_atracao' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toData(): AgendaFiltrosData
    {
        return new AgendaFiltrosData(
            periodo: $this->enum('periodo', PeriodoAgenda::class) ?? PeriodoAgenda::Proximos,
            cidade: $this->filled('cidade') ? $this->string('cidade')->toString() : null,
            latitude: $this->filled('latitude') ? $this->float('latitude') : null,
            longitude: $this->filled('longitude') ? $this->float('longitude') : null,
            raio_km: $this->filled('raio_km') ? $this->integer('raio_km') : null,
            categoria: $this->filled('categoria') ? $this->string('categoria')->toString() : null,
            gratuito: $this->boolean('gratuito'),
            com_atracao: $this->boolean('com_atracao'),
        );
    }
}
