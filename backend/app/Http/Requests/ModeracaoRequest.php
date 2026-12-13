<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\ModeracaoFormData;
use App\Enums\TipoAcaoModeracao;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Decisão sobre uma denúncia. O motivo é obrigatório: é a justificativa caso a pessoa conteste.
 */
final class ModeracaoRequest extends FormRequest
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
            'acao' => ['nullable', Rule::enum(TipoAcaoModeracao::class)->except([TipoAcaoModeracao::Reativacao])],
            'dias' => ['nullable', 'required_if:acao,'.TipoAcaoModeracao::Suspensao->value, 'integer', 'min:1', 'max:365'],
            'motivo' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['acao' => 'ação', 'dias' => 'dias de suspensão', 'motivo' => 'motivo'];
    }

    public function toData(): ModeracaoFormData
    {
        return new ModeracaoFormData(
            acao: $this->enum('acao', TipoAcaoModeracao::class),
            motivo: $this->string('motivo')->trim()->toString(),
            dias: $this->enum('acao', TipoAcaoModeracao::class) === TipoAcaoModeracao::Suspensao ? $this->integer('dias') : null,
        );
    }
}
