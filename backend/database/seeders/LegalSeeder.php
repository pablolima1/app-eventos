<?php

namespace Database\Seeders;

use App\Enums\TipoDocumentoLegal;
use App\Models\DocumentoLegal;
use Illuminate\Database\Seeder;

/**
 * Publica a versão 1.0 dos termos de uso e da política de privacidade (textos em database/seeders/legal).
 * Idempotente: não mexe em um documento que já existe, porque um texto aceito não pode mudar.
 * Para alterar um texto publicado, crie uma nova versão (as pessoas terão de aceitar de novo).
 */
class LegalSeeder extends Seeder
{
    public const string VERSAO_INICIAL = '1.0';

    public function run(): void
    {
        $valores = [
            '{{app}}' => config()->string('app.name'),
            '{{controlador}}' => config()->string('eventos.legal.controlador'),
            '{{contato}}' => config()->string('eventos.legal.contato'),
            '{{foro}}' => config()->string('eventos.legal.foro'),
            '{{idade_minima}}' => (string) config()->integer('eventos.idade_minima'),
            '{{minimo_presencas}}' => (string) config()->integer('eventos.perfil_publico.minimo_presencas'),
        ];

        foreach (TipoDocumentoLegal::cases() as $tipo) {
            if (DocumentoLegal::query()->where('tipo', $tipo)->exists()) {
                continue;
            }

            $texto = file_get_contents(__DIR__."/legal/{$tipo->value}.md")
                ?: throw new \RuntimeException("Texto de {$tipo->label()} não encontrado.");

            DocumentoLegal::query()->create([
                'tipo' => $tipo,
                'versao' => self::VERSAO_INICIAL,
                'conteudo' => strtr($texto, $valores),
                'publicado_em' => now(),
            ]);
        }
    }
}
