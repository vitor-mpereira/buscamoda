<?php

namespace App\Modules\Search\Http;

use App\Modules\Search\Actions\RankVisualSearch;
use App\Modules\Search\Actions\StartVisualSearch;
use App\Modules\Search\Models\VisualSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

final class VisualSearchController
{
    private const SESSION_KEY = 'visual_search_owner';

    public function store(StartVisualSearchRequest $request, StartVisualSearch $start): JsonResponse
    {
        $image = $request->file('image');
        abort_unless($image instanceof UploadedFile, 422);
        $owner = $request->session()->get(self::SESSION_KEY);
        if (! is_string($owner)) {
            $owner = Str::random(64);
            $request->session()->put(self::SESSION_KEY, $owner);
        }

        $search = $start->start(hash('sha256', $owner), $image);
        if ($search === null) {
            return $this->json(['message' => 'Aguarde uma das buscas em andamento antes de enviar outra imagem.'], 429);
        }

        return $this->json(['data' => $this->status($search)], 202)
            ->header('Location', route('api.search.visual.show', ['id' => $search->id], absolute: false));
    }

    public function show(VisualSearchResultsRequest $request, string $id, RankVisualSearch $rank): JsonResponse
    {
        $owner = $request->session()->get(self::SESSION_KEY);
        $search = is_string($owner)
            ? VisualSearch::query()->where('owner_hash', hash('sha256', $owner))
                ->find($id, ['id', 'status', 'expires_at', 'model_key', 'model_version'])
            : null;

        if ($search === null) {
            return $this->json(['message' => 'Busca não encontrada.'], 404);
        }
        if ($search->expires_at->lte(now())) {
            return $this->json(['data' => $this->status($search, 'expired')], 410);
        }

        $data = $this->status($search);
        if ($search->status !== 'completed') {
            if ($search->status === 'failed') {
                $data['fallback'] = $this->textFallback('Não foi possível analisar a imagem. Tente buscar pela descrição da peça.');
            }

            return $this->json(['data' => $data]);
        }

        /** @var array<string, mixed> $criteria */
        $criteria = $request->validated();
        $results = $rank->rank($search, $criteria);

        $data['offers'] = SearchOfferResource::collection($results->getCollection())->resolve($request);
        if ($results->total() === 0) {
            $data['fallback'] = $this->textFallback('Nenhuma oferta semelhante foi encontrada. Tente buscar pela descrição da peça.');
        }

        return $this->json([
            'data' => $data,
            'meta' => ['page' => $results->currentPage(), 'per_page' => $results->perPage(), 'total' => $results->total(), 'last_page' => $results->lastPage()],
            'links' => ['first' => $results->url(1), 'last' => $results->url($results->lastPage()), 'prev' => $results->previousPageUrl(), 'next' => $results->nextPageUrl()],
        ]);
    }

    /** @return array{id: string, status: string, expires_at: string} */
    private function status(VisualSearch $search, ?string $status = null): array
    {
        return ['id' => $search->id, 'status' => $status ?? $search->status, 'expires_at' => $search->expires_at->toISOString()];
    }

    /** @return array{type: string, message: string, search_url: string} */
    private function textFallback(string $message): array
    {
        return ['type' => 'text_search', 'message' => $message, 'search_url' => route('api.search.text', absolute: false)];
    }

    /** @param array<string, mixed> $data */
    private function json(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status, ['Cache-Control' => 'private, no-store']);
    }
}
