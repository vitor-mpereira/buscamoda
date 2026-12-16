<?php

namespace App\Modules\Search\Infrastructure;

use App\Modules\Search\Application\EmbeddingException;
use App\Modules\Search\Application\EmbeddingProvider;
use App\Modules\Search\Application\EmbeddingResult;
use App\Modules\Search\Application\ImageInput;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class HttpEmbeddingProvider implements EmbeddingProvider
{
    public function embedImage(ImageInput $image): EmbeddingResult
    {
        $token = config()->string('vision.internal_token');
        $url = config()->string('vision.internal_url');
        if (trim($token) === '' || trim($url) === '') {
            throw new EmbeddingException('O serviço de inferência visual não foi configurado.');
        }

        try {
            $response = Http::acceptJson()
                ->withToken($token)
                ->withoutRedirecting()
                ->connectTimeout(config()->integer('vision.connect_timeout'))
                ->timeout(config()->integer('vision.timeout'))
                ->withBody($image->bytes, $image->mime)
                ->post(rtrim($url, '/').'/internal/v1/embeddings/image');
        } catch (ConnectionException) {
            throw new EmbeddingException('O serviço de inferência visual está indisponível.');
        }

        if (! $response->successful()) {
            throw new EmbeddingException("O serviço de inferência visual retornou HTTP {$response->status()}.");
        }

        return $this->parseEmbedding($response->body());
    }

    private function parseEmbedding(string $body): EmbeddingResult
    {
        $data = json_decode($body, false, 8);
        $modelKey = config()->string('vision.model_key');
        $modelVersion = config()->string('vision.model_version');
        $dimension = config()->integer('vision.dimension');

        if (! is_object($data)
            || ($data->model_key ?? null) !== $modelKey
            || ($data->model_version ?? null) !== $modelVersion
            || ($data->dimension ?? null) !== $dimension
            || ! is_array($data->vector ?? null)
            || count($data->vector) !== $dimension) {
            throw new EmbeddingException('Os metadados do embedding são inválidos ou incompatíveis.');
        }

        $vector = [];
        $squaredNorm = 0.0;
        foreach ($data->vector as $value) {
            if ((! is_float($value) && ! is_int($value)) || ! is_finite((float) $value)) {
                throw new EmbeddingException('O vetor contém um valor inválido.');
            }
            $vector[] = (float) $value;
            $squaredNorm += (float) $value ** 2;
        }

        if (abs(sqrt($squaredNorm) - 1) > 1e-4) {
            throw new EmbeddingException('O vetor deve ter norma L2 unitária.');
        }

        return new EmbeddingResult($modelKey, $modelVersion, $vector);
    }
}
