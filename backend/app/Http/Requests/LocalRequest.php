<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\LocalFormData;
use App\Rules\Cep;
use App\Rules\Telefone;
use App\Support\Instagram;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rules\File;

/**
 * Validação de criação e edição de locais. A autorização fica na LocalPolicy.
 */
final class LocalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Remove máscaras e aceita o Instagram como "@usuario" ou link do perfil.
     */
    protected function prepareForValidation(): void
    {
        $digits = fn (string $key): ?string => $this->filled($key)
            ? (string) preg_replace('/\D/', '', $this->string($key)->toString())
            : null;

        $this->merge([
            'cep' => $digits('cep'),
            'telefone' => $digits('telefone'),
            'instagram' => Instagram::normalizar($this->string('instagram')->toString()),
            'parceiro' => $this->boolean('parceiro'),
            'verificado' => $this->boolean('verificado'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'cidade_id' => ['required', 'integer', 'exists:cidades,id'],
            'nome' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:2000'],
            'cep' => ['nullable', 'string', new Cep],
            'logradouro' => ['nullable', 'string', 'max:255'],
            'numero' => ['nullable', 'string', 'max:20'],
            'bairro' => ['nullable', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'instagram' => ['nullable', 'string', 'max:30', 'regex:/^[a-z0-9._]+$/'],
            'telefone' => ['nullable', 'string', new Telefone],
            'parceiro' => ['boolean'],
            'verificado' => ['boolean'],
            // Sem largura mínima por enquanto (temporário, pedido em 2026-12-19): muitos locais só têm fotos pequenas.
            'capa' => ['nullable', File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(15 * 1024)],
            'remover_capa' => ['boolean'],
            'horarios' => ['array', 'max:28'],
            'horarios.*.dia_semana' => ['required', 'integer', 'between:0,6'],
            'horarios.*.abre' => ['required', 'date_format:H:i'],
            'horarios.*.fecha' => ['required', 'date_format:H:i'],
            'excecoes' => ['array', 'max:60'],
            'excecoes.*.data' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'distinct'],
            'excecoes.*.fechado' => ['required', 'boolean'],
            'excecoes.*.abre' => ['nullable', 'required_if_declined:excecoes.*.fechado', 'date_format:H:i'],
            'excecoes.*.fecha' => ['nullable', 'required_if_declined:excecoes.*.fechado', 'date_format:H:i'],
            'excecoes.*.motivo' => ['nullable', 'string', 'max:80'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'cidade_id' => 'cidade',
            'cep' => 'CEP',
            'numero' => 'número',
            'descricao' => 'descrição',
            'horarios.*.abre' => 'horário de abertura',
            'horarios.*.fecha' => 'horário de fechamento',
            'excecoes.*.data' => 'data da exceção',
            'excecoes.*.abre' => 'horário de abertura',
            'excecoes.*.fecha' => 'horário de fechamento',
            'excecoes.*.motivo' => 'motivo',
        ];
    }

    /**
     * Formulário enviado como multipart (por causa da foto): sem horários ou exceções, a lista nem chega.
     */
    public function toData(): LocalFormData
    {
        return LocalFormData::from(['horarios' => [], 'excecoes' => [], ...$this->validated()]);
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
