<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\FonteEvento;
use App\Enums\PrecoTipo;
use App\Enums\StatusEvento;
use App\Models\Atracao;
use App\Models\Categoria;
use App\Models\Evento;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * Dados de entrada para criar/atualizar um evento (EventoRequest::toData()).
 * Também tipa o formulário no front: App.Data.EventoFormData
 *
 * Datas no formato do input datetime-local ("2026-12-20T21:00"), no fuso da aplicação.
 */
final class EventoFormData extends Data
{
    public const string FORMATO_DATA = 'Y-m-d\TH:i';

    /**
     * @param  list<int>  $categoria_ids
     * @param  list<int>  $atracao_ids  Na ordem de apresentação
     */
    public function __construct(
        public int $local_id,
        public string $titulo,
        public ?string $descricao,
        public string $inicia_em,
        public ?string $termina_em,
        public PrecoTipo $preco_tipo,
        public ?int $preco_min,
        public ?int $preco_max,
        public ?string $link_ingresso,
        public StatusEvento $status,
        public FonteEvento $fonte,
        public ?string $fonte_url,
        public array $categoria_ids,
        public array $atracao_ids,
    ) {}

    /**
     * Valores atuais do evento para preencher o formulário de edição.
     * Espera as relações `categorias` e `atracoes` carregadas.
     */
    public static function fromModel(Evento $evento): self
    {
        return new self(
            local_id: $evento->local_id,
            titulo: $evento->titulo,
            descricao: $evento->descricao,
            inicia_em: $evento->inicia_em->format(self::FORMATO_DATA),
            termina_em: $evento->termina_em?->format(self::FORMATO_DATA),
            preco_tipo: $evento->preco_tipo,
            preco_min: $evento->preco_min,
            preco_max: $evento->preco_max,
            link_ingresso: $evento->link_ingresso,
            status: $evento->status,
            fonte: $evento->fonte,
            fonte_url: $evento->fonte_url,
            categoria_ids: array_values($evento->categorias->map(fn (Categoria $categoria): int => $categoria->id)->all()),
            atracao_ids: array_values($evento->atracoes->map(fn (Atracao $atracao): int => $atracao->id)->all()),
        );
    }

    /**
     * Atributos do Model (cidade, slug, publicado_em e criador são definidos pelo EventoService).
     * Preços só valem para eventos pagos.
     *
     * @return array<string, mixed>
     */
    public function toModelAttributes(): array
    {
        $pago = $this->preco_tipo === PrecoTipo::Pago;

        return [
            'local_id' => $this->local_id,
            'titulo' => $this->titulo,
            'descricao' => $this->descricao,
            'inicia_em' => CarbonImmutable::createFromFormat(self::FORMATO_DATA, $this->inicia_em),
            'termina_em' => $this->termina_em !== null
                ? CarbonImmutable::createFromFormat(self::FORMATO_DATA, $this->termina_em)
                : null,
            'preco_tipo' => $this->preco_tipo,
            'preco_min' => $pago ? $this->preco_min : null,
            'preco_max' => $pago ? $this->preco_max : null,
            'link_ingresso' => $this->link_ingresso,
            'status' => $this->status,
            'fonte' => $this->fonte,
            'fonte_url' => $this->fonte_url,
        ];
    }
}
