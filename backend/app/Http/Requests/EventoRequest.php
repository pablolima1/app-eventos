<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\EventoFormData;
use App\Enums\FonteEvento;
use App\Enums\PrecoTipo;
use App\Enums\StatusEvento;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

/**
 * Validação de criação e edição de eventos. A autorização fica na EventoPolicy.
 */
final class EventoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'categoria_ids' => $this->input('categoria_ids') ?? [],
            'atracao_ids' => $this->input('atracao_ids') ?? [],
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $formato = 'date_format:'.EventoFormData::FORMATO_DATA;

        return [
            'local_id' => ['required', 'integer', Rule::exists('locais', 'id')->withoutTrashed()],
            'titulo' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:5000'],
            'inicia_em' => ['required', $formato],
            'termina_em' => ['nullable', $formato, 'after:inicia_em'],
            'preco_tipo' => ['required', Rule::enum(PrecoTipo::class)],
            'preco_min' => ['nullable', 'integer', 'min:0'],
            'preco_max' => ['nullable', 'integer', 'min:0', 'gte:preco_min'],
            'link_ingresso' => ['nullable', 'url', 'max:255'],
            'status' => ['required', Rule::enum(StatusEvento::class)],
            'fonte' => ['required', Rule::enum(FonteEvento::class)],
            'fonte_url' => ['nullable', 'url', 'max:255'],
            'categoria_ids' => ['array'],
            'categoria_ids.*' => ['integer', 'distinct', 'exists:categorias,id'],
            'atracao_ids' => ['array'],
            'atracao_ids.*' => ['integer', 'distinct', Rule::exists('atracoes', 'id')->withoutTrashed()],
            // Sem largura mínima por enquanto (temporário, pedido em 2026-12-19), como na foto do local.
            'capa' => ['nullable', File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(15 * 1024)],
            'remover_capa' => ['boolean'],
            'sugestao_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'local_id' => 'local',
            'titulo' => 'título',
            'descricao' => 'descrição',
            'inicia_em' => 'início',
            'termina_em' => 'término',
            'preco_tipo' => 'preço',
            'preco_min' => 'preço mínimo',
            'preco_max' => 'preço máximo',
            'link_ingresso' => 'link do ingresso',
            'fonte_url' => 'link da fonte',
            'categoria_ids.*' => 'categoria',
            'atracao_ids.*' => 'atração',
        ];
    }

    public function toData(): EventoFormData
    {
        return EventoFormData::from($this->safe()->except(['capa', 'remover_capa', 'sugestao_id']));
    }

    /**
     * Sugestão do "Divulgue seu evento" que este cadastro aprova (só no cadastro).
     */
    public function sugestaoId(): ?int
    {
        return $this->filled('sugestao_id') ? $this->integer('sugestao_id') : null;
    }

    /**
     * Nova capa enviada (null = manter a atual, a menos que `remover_capa` venha marcado).
     */
    public function capa(): ?UploadedFile
    {
        $arquivo = $this->file('capa');

        return $arquivo instanceof UploadedFile ? $arquivo : null;
    }
}
