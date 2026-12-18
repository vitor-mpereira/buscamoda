<?php

namespace Tests\Integration;

use App\Modules\Catalog\Models\Offer;
use App\Modules\Catalog\Models\OfferImage;
use App\Modules\Search\Application\EmbeddingException;
use App\Modules\Search\Application\EmbeddingProvider;
use App\Modules\Search\Application\EmbeddingResult;
use App\Modules\Search\Application\ImageInput;
use App\Modules\Search\Jobs\ProcessVisualSearch;
use App\Modules\Search\Models\VisualSearch;
use App\Modules\Supplier\Models\Supplier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

class VisualSearchTest extends PostgresTestCase
{
    private const UPLOAD = '/api/v1/search/image';

    protected function setUp(): void
    {
        parent::setUp();
        $this->signInSubscriber();
        Storage::fake('visual_queries');
        Bus::fake([ProcessVisualSearch::class]);
    }

    private function upload(?UploadedFile $image = null): TestResponse
    {
        return $this->post(self::UPLOAD, ['image' => $image ?? UploadedFile::fake()->image('private-name.png', 32, 24)], ['Accept' => 'application/json']);
    }

    /** @return list<float> */
    private function vector(float $first, float $second): array
    {
        return [$first, $second, ...array_fill(0, 766, 0.0)];
    }

    private function offer(string $state = 'SP', string $status = 'published'): Offer
    {
        $supplier = Supplier::factory()->create([
            'state' => $state, 'status' => 'active', 'authorization_status' => 'authorized', 'authorized_at' => now()->subDay(),
        ]);

        return Offer::factory()->for($supplier)->create(['status' => $status, 'expires_at' => now()->addDay()]);
    }

    /** @param list<float> $vector */
    private function catalogEmbedding(Offer $offer, array $vector, ?string $version = null, bool $stale = false, bool $authorized = true): void
    {
        $image = OfferImage::factory()->for($offer)->create(['authorized_at' => $authorized ? now()->subHour() : null]);
        DB::table('image_embeddings')->insert([
            'image_id' => $image->id,
            'image_checksum' => $stale ? str_repeat('a', 64) : $image->checksum,
            'model_key' => config()->string('vision.model_key'),
            'model_version' => $version ?? config()->string('vision.model_version'),
            'vector' => json_encode($vector, JSON_THROW_ON_ERROR),
            'status' => 'ready',
            'indexed_at' => now(),
        ]);
    }

    public function test_upload_rank_pagination_and_read_time_catalog_eligibility(): void
    {
        $best = $this->offer();
        $second = $this->offer('RJ');
        $this->catalogEmbedding($best, $this->vector(1, 0));
        $this->catalogEmbedding($best, $this->vector(0.6, 0.8));
        $this->catalogEmbedding($second, $this->vector(0.8, 0.6));
        $this->catalogEmbedding($this->offer(status: 'draft'), $this->vector(1, 0));
        $this->catalogEmbedding($this->offer(), $this->vector(1, 0), version: 'other');
        $this->catalogEmbedding($this->offer(), $this->vector(1, 0), stale: true);
        $partlyAuthorized = $this->offer();
        OfferImage::factory()->for($partlyAuthorized)->create(['authorized_at' => now()->subHour()]);
        $this->catalogEmbedding($partlyAuthorized, $this->vector(1, 0), authorized: false);

        $response = $this->upload()->assertAccepted()->assertJsonPath('data.status', 'pending');
        $id = $response->json('data.id');
        $location = $response->headers->get('Location');
        $this->assertSame('/api/v1/search/'.$id, $location);
        $search = VisualSearch::query()->findOrFail($id);
        $this->assertStringNotContainsString('private-name', $search->temporary_object_key);
        Storage::disk('visual_queries')->assertExists($search->temporary_object_key);
        Bus::assertDispatched(ProcessVisualSearch::class, fn (ProcessVisualSearch $job): bool => $job->searchId === $id && $job->queue === 'vision-search');
        $this->getJson($location)->assertOk()->assertJsonPath('data.status', 'pending');

        $provider = $this->mock(EmbeddingProvider::class);
        $provider->shouldReceive('embedImage')->once()->andReturnUsing(function (ImageInput $input) use ($id): EmbeddingResult {
            $this->assertDatabaseHas('search_requests', ['id' => $id, 'status' => 'processing']);
            $this->assertSame('image/webp', $input->mime);
            $this->assertSame(IMAGETYPE_WEBP, getimagesizefromstring($input->bytes)[2]);

            return new EmbeddingResult(config()->string('vision.model_key'), config()->string('vision.model_version'), $this->vector(1, 0));
        });
        app()->call([(new ProcessVisualSearch($id)), 'handle']);

        $this->getJson($location.'?per_page=1')->assertOk()->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.offers.0.id', $best->id)->assertJsonPath('meta.total', 2)
            ->assertJsonMissingPath('data.vector')->assertJsonMissingPath('data.temporary_object_key');
        $this->getJson($location.'?per_page=1&page=2')->assertOk()->assertJsonPath('data.offers.0.id', $second->id);
        $this->getJson($location.'?state[]=RJ')->assertOk()->assertJsonPath('data.offers.0.id', $second->id)->assertJsonPath('meta.total', 1);

        $best->supplier()->update(['authorization_status' => 'revoked']);
        $this->getJson($location)->assertOk()->assertJsonPath('data.offers.0.id', $second->id)->assertJsonPath('meta.total', 1);
        $this->withSession(['visual_search_owner' => 'separate-session'])->getJson($location)->assertNotFound();
    }

    public function test_expired_search_is_private_and_its_photo_and_vector_are_purged(): void
    {
        $this->freezeTime();
        $id = $this->upload()->assertAccepted()->json('data.id');
        $entry = VisualSearch::query()->findOrFail($id);
        VisualSearch::query()->whereKey($id)->update(['status' => 'completed', 'vector' => json_encode($this->vector(1, 0))]);

        $this->travel(24)->hours();
        $this->getJson('/api/v1/search/'.$id)->assertGone()->assertJsonPath('data.status', 'expired');
        $owner = session()->get('visual_search_owner');
        $this->withSession(['visual_search_owner' => 'different-session'])->getJson('/api/v1/search/'.$id)->assertNotFound();
        $this->artisan('search:purge-expired')->assertSuccessful();
        $this->assertDatabaseHas('search_requests', ['id' => $id, 'status' => 'expired', 'vector' => null, 'temporary_object_key' => null]);
        Storage::disk('visual_queries')->assertMissing($entry->temporary_object_key);

        $this->travel(24)->hours();
        $this->artisan('search:purge-expired')->assertSuccessful();
        $this->assertDatabaseMissing('search_requests', ['id' => $id]);
        $this->withSession(['visual_search_owner' => $owner])->getJson('/api/v1/search/'.$id)->assertNotFound();
    }

    public function test_rejects_invalid_media_and_limits_concurrent_searches(): void
    {
        $this->upload(UploadedFile::fake()->createWithContent('file.png', '<svg/>'))->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->assertDatabaseEmpty('search_requests');
        $this->upload()->assertAccepted();
        $this->upload()->assertAccepted();
        $this->upload()->assertTooManyRequests();
        $this->assertDatabaseCount('search_requests', 2);
    }

    public function test_terminal_inference_failure_returns_failed_status_and_text_search_still_works(): void
    {
        $id = $this->upload()->assertAccepted()->json('data.id');
        $provider = $this->mock(EmbeddingProvider::class);
        $provider->shouldReceive('embedImage')->once()->andThrow(new EmbeddingException('Serviço indisponível'));
        $job = new ProcessVisualSearch($id);

        try {
            $job->handle($provider);
            $this->fail('The worker must propagate inference failures to the queue.');
        } catch (EmbeddingException) {
            $job->failed();
        }

        $this->getJson('/api/v1/search/'.$id)->assertOk()->assertJsonPath('data.status', 'failed')
            ->assertJsonPath('data.fallback.type', 'text_search')->assertJsonPath('data.fallback.search_url', '/api/v1/search')
            ->assertJsonMissingPath('data.offers');
        $this->getJson('/api/v1/search')->assertOk();
    }

    public function test_completed_search_without_matches_suggests_text_fallback(): void
    {
        $id = $this->upload()->assertAccepted()->json('data.id');
        VisualSearch::query()->whereKey($id)->update([
            'status' => 'completed', 'vector' => json_encode($this->vector(1, 0)),
        ]);

        $this->getJson('/api/v1/search/'.$id)->assertOk()->assertJsonPath('data.status', 'completed')
            ->assertJsonCount(0, 'data.offers')->assertJsonPath('data.fallback.type', 'text_search')
            ->assertJsonPath('data.fallback.search_url', '/api/v1/search')->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/search/'.$id)->assertOk();
        $this->assertDatabaseCount('analytics_events', 2);
        $this->assertDatabaseHas('analytics_events', ['event' => 'search_completed', 'search_type' => 'image', 'result_count' => 0]);
    }
}
