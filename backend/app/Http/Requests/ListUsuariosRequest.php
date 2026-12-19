<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\UsuarioFiltrosData;
use App\Enums\PapelUsuario;
use App\Enums\SortDirection;
use App\Enums\StatusUsuario;
use App\Enums\UsuarioOrdenacao;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros da listagem de contas (query string).
 */
final class ListUsuariosRequest extends FormRequest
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
            'status' => ['nullable', Rule::enum(StatusUsuario::class)],
            'papel' => ['nullable', Rule::enum(PapelUsuario::class)],
            'ordenar' => ['nullable', Rule::enum(UsuarioOrdenacao::class)],
            'direcao' => ['nullable', Rule::enum(SortDirection::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toData(): UsuarioFiltrosData
    {
        return new UsuarioFiltrosData(
            busca: $this->filled('busca') ? $this->string('busca')->trim()->toString() : null,
            status: $this->enum('status', StatusUsuario::class),
            papel: $this->enum('papel', PapelUsuario::class),
            ordenar: $this->enum('ordenar', UsuarioOrdenacao::class) ?? UsuarioOrdenacao::CriadoEm,
            direcao: $this->enum('direcao', SortDirection::class) ?? SortDirection::Desc,
        );
    }
}
