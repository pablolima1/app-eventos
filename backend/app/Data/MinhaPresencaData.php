<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\StatusPresenca;
use App\Enums\Visibilidade;
use App\Models\Presenca;
use Spatie\LaravelData\Data;

final class MinhaPresencaData extends Data
{
    public function __construct(
        public StatusPresenca $status,
        public Visibilidade $visibilidade,
    ) {}

    public static function fromModel(Presenca $presenca): self
    {
        return new self(status: $presenca->status, visibilidade: $presenca->visibilidade);
    }
}
