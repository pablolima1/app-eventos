<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Data\EventoFormData;
use App\Data\SugestaoEventoFormData;
use App\Enums\PrecoTipo;
use App\Enums\RelacaoSugestao;
use App\Rules\Telefone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * "Divulgue seu evento" (aberto, sem login). `site` é uma armadilha para robôs: fica escondido no formulário.
 */
final class SugestaoEventoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'contato_telefone' => $this->filled('contato_telefone')
                ? (string) preg_replace('/\D/', '', $this->string('contato_telefone')->toString())
                : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $formato = 'date_format:'.EventoFormData::FORMATO_DATA;

        return [
            'cidade' => ['required', 'string', Rule::exists('cidades', 'slug')->where('ativa', true)],
            'local_nome' => ['required', 'string', 'max:150'],
            'titulo' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:3000'],
            'inicia_em' => ['required', $formato, 'after:now', 'before:+1 year'],
            'termina_em' => ['nullable', $formato, 'after:inicia_em'],
            'preco_tipo' => ['required', Rule::enum(PrecoTipo::class)],
            'preco_min' => ['nullable', 'required_if:preco_tipo,pago', 'integer', 'min:1', 'max:10000000'],
            'link' => ['nullable', 'url', 'max:255'],
            'relacao' => ['required', Rule::enum(RelacaoSugestao::class)],
            'contato_nome' => ['required', 'string', 'max:120'],
            'contato_telefone' => ['required', 'string', new Telefone],
            'site' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'local_nome' => 'local',
            'titulo' => 'nome do evento',
            'descricao' => 'descrição',
            'inicia_em' => 'início',
            'termina_em' => 'término',
            'preco_tipo' => 'entrada',
            'preco_min' => 'valor da entrada',
            'relacao' => 'sua relação com o evento',
            'contato_nome' => 'seu nome',
            'contato_telefone' => 'WhatsApp',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cidade.exists' => 'Escolha uma das cidades do app.',
            'inicia_em.after' => 'O evento precisa ser numa data futura.',
            'inicia_em.before' => 'Só divulgamos eventos do próximo ano.',
            'preco_min.required_if' => 'Informe o valor da entrada.',
        ];
    }

    public function toData(): SugestaoEventoFormData
    {
        return SugestaoEventoFormData::from($this->safe()->except('site'));
    }
}
