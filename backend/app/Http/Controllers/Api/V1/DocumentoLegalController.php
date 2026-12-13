<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Data\DocumentoLegalData;
use App\Enums\TipoDocumentoLegal;
use App\Http\Controllers\Controller;
use App\Models\DocumentoLegal;
use App\Services\DocumentoLegalService;
use Illuminate\Http\JsonResponse;

/**
 * Termos de uso e política de privacidade em vigor (públicos: abrem antes do login).
 */
final class DocumentoLegalController extends Controller
{
    public function __construct(
        private readonly DocumentoLegalService $documentoLegalService,
    ) {}

    /**
     * Versão em vigor de cada documento, sem o texto (para registrar o aceite).
     */
    public function index(): JsonResponse
    {
        return response()->json(
            $this->documentoLegalService->vigentes()
                ->map(fn (DocumentoLegal $documento): DocumentoLegalData => DocumentoLegalData::fromModel($documento)),
        );
    }

    public function show(TipoDocumentoLegal $tipo): DocumentoLegalData
    {
        $documento = $this->documentoLegalService->vigente($tipo) ?? abort(404, 'Documento ainda não publicado.');

        return DocumentoLegalData::fromModel($documento, comConteudo: true);
    }
}
