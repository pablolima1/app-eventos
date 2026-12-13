<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Estilos musicais e tipos de evento usados nos filtros. Idempotente: pode rodar em produção.
 */
class CategoriaSeeder extends Seeder
{
    public function run(): void
    {
        $categorias = [
            'Sertanejo', 'Pagode e samba', 'Funk', 'Eletrônica', 'Rock', 'MPB', 'Forró', 'Axé', 'Rap e hip-hop',
            'Música ao vivo', 'Festa junina', 'Stand-up',
        ];

        foreach ($categorias as $nome) {
            Categoria::query()->updateOrCreate(['slug' => Str::slug($nome)], ['nome' => $nome]);
        }
    }
}
