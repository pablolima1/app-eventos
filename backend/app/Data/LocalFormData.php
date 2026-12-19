<?php

declare(strict_types=1);

namespace App\Data;

use App\Support\Coordenadas;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * Dados de entrada para criar/atualizar um local (LocalRequest::toData()).
 * Também tipa o formulário no front: App.Data.LocalFormData
 */
final class LocalFormData extends Data
{
    /**
     * @param  list<LocalHorarioData>  $horarios  Horário semanal de funcionamento (vazio = sem horário fixo)
     * @param  list<LocalExcecaoData>  $excecoes  Exceções de hoje em diante (fechado ou horário especial num dia)
     */
    public function __construct(
        public int $cidade_id,
        public string $nome,
        public ?string $descricao,
        public ?string $cep,
        public ?string $logradouro,
        public ?string $numero,
        public ?string $bairro,
        public float $latitude,
        public float $longitude,
        public ?string $instagram,
        public ?string $telefone,
        public bool $parceiro,
        public bool $verificado,
        #[DataCollectionOf(LocalHorarioData::class)]
        public array $horarios = [],
        #[DataCollectionOf(LocalExcecaoData::class)]
        public array $excecoes = [],
    ) {}

    /**
     * Atributos para preencher o Model (o slug é definido pelo LocalService; horários e exceções são gravados à parte).
     *
     * @return array<string, mixed>
     */
    public function toModelAttributes(): array
    {
        return [
            'cidade_id' => $this->cidade_id,
            'nome' => $this->nome,
            'descricao' => $this->descricao,
            'cep' => $this->cep,
            'logradouro' => $this->logradouro,
            'numero' => $this->numero,
            'bairro' => $this->bairro,
            'localizacao' => new Coordenadas($this->latitude, $this->longitude),
            'instagram' => $this->instagram,
            'telefone' => $this->telefone,
            'parceiro' => $this->parceiro,
            'verificado' => $this->verificado,
        ];
    }
}
