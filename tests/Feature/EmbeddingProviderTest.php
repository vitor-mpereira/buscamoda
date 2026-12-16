<?php

namespace Tests\Feature;

use App\Modules\Search\Application\EmbeddingException;
use App\Modules\Search\Application\EmbeddingProvider;
use App\Modules\Search\Application\ImageInput;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Fakes\FakeEmbeddingProvider;
use Tests\TestCase;

class EmbeddingProviderTest extends TestCase
{
    private const URL = 'http://vision:8000/internal/v1/embeddings/image';

    protected function setUp(): void
    {
        parent::setUp();
        config(['vision.internal_url' => 'http://vision:8000', 'vision.internal_token' => 'test-token']);
        Http::preventStrayRequests();
    }

    /** @return array{model_key: string, model_version: string, dimension: int, vector: list<float>} */
    private function payload(): array
    {
        $embedding = (new FakeEmbeddingProvider)->embedImage(new ImageInput('bytes', 'image/png'));

        return [
            'model_key' => config()->string('vision.model_key'),
            'model_version' => config()->string('vision.model_version'),
            'dimension' => $embedding->dimension(),
            'vector' => $embedding->vector,
        ];
    }

    public function test_sends_authenticated_binary_and_returns_expected_embedding(): void
    {
        $payload = $this->payload();
        Http::fake([self::URL => Http::response($payload)]);
        $image = new ImageInput("\x89PNG\x00", 'image/png');

        $result = app(EmbeddingProvider::class)->embedImage($image);

        $this->assertSame($payload['vector'], $result->vector);
        $this->assertSame($payload['model_key'], $result->modelKey);
        $this->assertSame($payload['model_version'], $result->modelVersion);
        $this->assertSame(768, $result->dimension());
        Http::assertSent(fn (Request $request): bool => $request->url() === self::URL
            && $request->method() === 'POST'
            && $request->hasHeader('Authorization', 'Bearer test-token')
            && $request->hasHeader('Content-Type', 'image/png')
            && $request->body() === $image->bytes);
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function invalidPayloads(): array
    {
        return [
            'other model' => [['model_key' => 'other']],
            'other version' => [['model_version' => 'other']],
            'other dimension' => [['dimension' => 512]],
            'short vector' => [['vector' => [1.0]]],
            'object vector' => [['vector' => (object) array_fill(0, 768, 0)]],
            'string in vector' => [['vector' => array_fill(0, 768, '1')]],
            'zero vector' => [['vector' => array_fill(0, 768, 0)]],
        ];
    }

    /** @param array<string, mixed> $overrides */
    #[DataProvider('invalidPayloads')]
    public function test_rejects_incompatible_or_invalid_embeddings(array $overrides): void
    {
        Http::fake([self::URL => Http::response($overrides + $this->payload())]);

        $this->expectException(EmbeddingException::class);
        app(EmbeddingProvider::class)->embedImage(new ImageInput('bytes', 'image/png'));
    }

    public function test_rejects_malformed_json(): void
    {
        Http::fake([self::URL => Http::response('{')]);

        $this->expectException(EmbeddingException::class);
        app(EmbeddingProvider::class)->embedImage(new ImageInput('bytes', 'image/png'));
    }

    public function test_reports_connection_failure_without_exposing_upstream_details(): void
    {
        Http::fake([self::URL => Http::failedConnection('cURL error 28: Operation timed out')]);

        $this->expectException(EmbeddingException::class);
        $this->expectExceptionMessage('O serviço de inferência visual está indisponível.');
        app(EmbeddingProvider::class)->embedImage(new ImageInput('bytes', 'image/png'));
    }

    public function test_rejects_redirects_from_inference_service(): void
    {
        Http::fake([self::URL => Http::response('', 302, ['Location' => 'http://example.test'])]);

        $this->expectException(EmbeddingException::class);
        $this->expectExceptionMessage('HTTP 302');
        app(EmbeddingProvider::class)->embedImage(new ImageInput('bytes', 'image/png'));
    }

    public function test_can_replace_provider_with_deterministic_fake(): void
    {
        $this->app->instance(EmbeddingProvider::class, new FakeEmbeddingProvider);

        $result = app(EmbeddingProvider::class)->embedImage(new ImageInput('bytes', 'image/png'));

        $this->assertSame('fake-encoder', $result->modelKey);
        $this->assertSame(768, $result->dimension());
        Http::assertNothingSent();
    }
}
