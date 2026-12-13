<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Enums\TipoDocumentoLegal;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/v1/eu/termos: as versões que a pessoa leu, por tipo ({"versoes": {"termos_uso": "1.0", ...}}).
 */
final class AceiteTermosRequest extends FormRequest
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
        $tipos = array_map(fn (TipoDocumentoLegal $tipo): string => $tipo->value, TipoDocumentoLegal::cases());

        return [
            'versoes' => ['required', 'array:'.implode(',', $tipos)],
            'versoes.*' => ['required', 'string', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function versoes(): array
    {
        /** @var array<string, string> $versoes */
        $versoes = $this->validated('versoes');

        return $versoes;
    }
}
