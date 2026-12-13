<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\DenunciaFiltrosData;
use App\Enums\SituacaoDenuncia;
use App\Enums\TipoAlvoDenuncia;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros da fila de moderação (query string).
 */
final class ListDenunciasRequest extends FormRequest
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
            'situacao' => ['nullable', Rule::enum(SituacaoDenuncia::class)],
            'tipo' => ['nullable', Rule::enum(TipoAlvoDenuncia::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toData(): DenunciaFiltrosData
    {
        return new DenunciaFiltrosData(
            situacao: $this->enum('situacao', SituacaoDenuncia::class) ?? SituacaoDenuncia::Pendentes,
            tipo: $this->enum('tipo', TipoAlvoDenuncia::class),
        );
    }
}
