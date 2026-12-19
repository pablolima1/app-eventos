<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Data\EventoDetalheData;
use App\Data\EventoResumoData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AgendaRequest;
use App\Models\User;
use App\Services\AgendaService;
use App\Services\PresencaService;
use App\Support\Imagem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Spatie\LaravelData\PaginatedDataCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Agenda pública: não exige login (o link do evento abre para qualquer pessoa).
 */
final class EventoController extends Controller
{
    public function __construct(
        private readonly AgendaService $agendaService,
        private readonly PresencaService $presencaService,
    ) {}

    /**
     * O token é opcional: com ele, cada evento traz os amigos que vão.
     *
     * @return PaginatedDataCollection<int, EventoResumoData>
     */
    public function index(AgendaRequest $request): PaginatedDataCollection
    {
        $user = $request->user('sanctum');

        return EventoResumoData::collect(
            $this->agendaService->listar($request->toData(), $user instanceof User ? $user : null),
            PaginatedDataCollection::class,
        );
    }

    /**
     * O token é opcional: com ele, a resposta traz a presença do próprio usuário.
     */
    public function show(Request $request, string $slug): EventoDetalheData
    {
        $evento = $this->agendaService->evento($slug);
        $user = $request->user('sanctum');

        return EventoDetalheData::fromModel(
            $evento,
            $this->agendaService->perfilPublico($evento),
            $this->presencaService->minhaPresenca($evento, $user instanceof User ? $user : null),
        );
    }

    /**
     * A capa do evento (ou a foto do local) passando pela API, que tem CORS: o app desenha a imagem
     * num canvas para o Story, e o navegador só deixa exportar o canvas com imagem liberada por CORS.
     */
    public function capa(string $slug): StreamedResponse
    {
        $evento = $this->agendaService->evento($slug);
        $capa = $evento->capa ?? $evento->local->capa;
        abort_if($capa === null, 404);

        return Storage::disk(Imagem::DISCO)->response($capa->caminho(max($capa->larguras)), null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
