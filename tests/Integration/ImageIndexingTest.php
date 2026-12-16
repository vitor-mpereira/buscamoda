<?php

namespace Tests\Integration;

use App\Modules\Catalog\Models\Offer;
use App\Modules\Catalog\Models\OfferImage;
use App\Modules\Search\Actions\IndexOfferImage;
use App\Modules\Search\Application\EmbeddingException;
use App\Modules\Search\Application\EmbeddingProvider;
use App\Modules\Search\Application\EmbeddingResult;
use App\Modules\Search\Application\ImageEmbeddingTarget;
use App\Modules\Search\Application\ImageInput;
use App\Modules\Search\Jobs\IndexOfferImageJob;
use App\Modules\Supplier\Models\Supplier;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageIndexingTest extends PostgresTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function image(string $status = 'published'): OfferImage
    {
        $supplier = Supplier::factory()->create([
            'status' => 'active', 'authorization_status' => 'authorized', 'authorized_at' => now()->subDay(),
        ]);
        $offer = Offer::factory()->for($supplier)->create(['status' => $status, 'expires_at' => now()->addDay()]);
        $image = OfferImage::factory()->for($offer)->create(['authorized_at' => now()->subHour()]);
        Storage::disk('local')->put($image->object_key, $image->object_key);

        return $image;
    }

    private function target(OfferImage $image): ImageEmbeddingTarget
    {
        return new ImageEmbeddingTarget($image->id, $image->checksum, config()->string('vision.model_key'), config()->string('vision.model_version'));
    }

    private function embedding(): EmbeddingResult
    {
        $vector = array_fill(0, 768, 0.0);
        $vector[0] = 1.0;

        return new EmbeddingResult(config()->string('vision.model_key'), config()->string('vision.model_version'), $vector);
    }

    public function test_scans_only_eligible_images_without_a_current_embedding(): void
    {
        Queue::fake();
        $candidate = $this->image();
        $this->image('draft');
        $expired = $this->image();
        $expired->offer()->update(['expires_at' => now()->subMinute()]);
        $revoked = $this->image();
        $revoked->offer->supplier()->update(['authorization_status' => 'revoked']);
        $unauthorized = $this->image();
        $unauthorized->forceFill(['authorized_at' => null])->save();
        $failed = $this->image();
        (new IndexOfferImageJob($this->target($failed)))->failed(new EmbeddingException('Indisponível'));

        $this->artisan('search:index-images')->assertSuccessful();

        Queue::assertPushed(IndexOfferImageJob::class, 1);
        Queue::assertPushedOn(IndexOfferImageJob::QUEUE, IndexOfferImageJob::class,
            fn (IndexOfferImageJob $job): bool => $job->target->imageId === $candidate->id);

        $this->artisan('search:index-images', ['--retry-failed' => true])->assertSuccessful();
        Queue::assertPushed(IndexOfferImageJob::class,
            fn (IndexOfferImageJob $job): bool => $job->target->imageId === $failed->id);
    }

    public function test_reprocessing_is_idempotent_and_versions_can_be_reindexed_separately(): void
    {
        $image = $this->image();
        $target = $this->target($image);
        $this->mock(EmbeddingProvider::class)->shouldReceive('embedImage')->twice()
            ->withArgs(fn (ImageInput $input): bool => $input->bytes === $image->object_key && $input->mime === 'image/png')
            ->andReturnUsing(fn () => $this->embedding());
        $index = app(IndexOfferImage::class);

        $index->execute($target);
        $index->execute($target);
        (new IndexOfferImageJob($target))->failed(new EmbeddingException('Falha atrasada'));

        $row = DB::table('image_embeddings')->selectRaw('status, image_checksum, vector_dims(vector) AS dimensions, vector_norm(vector) AS norm')->sole();
        $this->assertSame('ready', $row->status);
        $this->assertSame($image->checksum, $row->image_checksum);
        $this->assertSame(768, (int) $row->dimensions);
        $this->assertSame(1.0, (float) $row->norm);

        Queue::fake();
        $this->artisan('search:index-images')->assertSuccessful();
        Queue::assertNothingPushed();

        config(['vision.model_version' => 'next-version']);
        $this->artisan('search:index-images')->assertSuccessful();
        Queue::assertPushed(IndexOfferImageJob::class, fn (IndexOfferImageJob $job): bool => $job->target->modelVersion === 'next-version');
        $index->execute($this->target($image));

        $this->assertDatabaseCount('image_embeddings', 2);
        $image->delete();
        $this->assertDatabaseEmpty('image_embeddings');
    }

    public function test_result_from_an_image_replaced_during_inference_is_discarded(): void
    {
        $image = $this->image();
        $target = $this->target($image);
        $this->mock(EmbeddingProvider::class)->shouldReceive('embedImage')->twice()->andReturnUsing(function () use ($image, $target): EmbeddingResult {
            if ($image->checksum === $target->checksum) {
                $image->update(['checksum' => hash('sha256', 'new-image')]);
                Storage::disk('local')->put($image->object_key, 'new-image');
            }

            return $this->embedding();
        });
        $index = app(IndexOfferImage::class);

        $index->execute($target);
        $index->execute($target);
        (new IndexOfferImageJob($target))->failed(new EmbeddingException('Falha atrasada'));
        $this->assertDatabaseEmpty('image_embeddings');

        $index->execute($this->target($image));
        $this->assertDatabaseHas('image_embeddings', ['image_checksum' => $image->checksum, 'status' => 'ready']);
    }

    public function test_redis_worker_retries_and_records_terminal_failure_then_recovers(): void
    {
        $this->freezeTime();
        $image = $this->image();
        $queue = 'catalog-test-index-'.Str::uuid();
        $provider = $this->mock(EmbeddingProvider::class);
        $provider->shouldReceive('embedImage')->times(3)->andThrow(new EmbeddingException('Serviço indisponível'));
        IndexOfferImageJob::dispatch($this->target($image))->onConnection('redis')->onQueue($queue);
        $workerOptions = ['connection' => 'redis', '--queue' => $queue, '--once' => true, '--sleep' => 0, '--quiet' => true];

        try {
            Artisan::call('queue:work', $workerOptions);
            $this->assertDatabaseEmpty('image_embeddings');
            $this->assertDatabaseEmpty('failed_jobs');

            $this->travel(16)->seconds();
            Artisan::call('queue:work', $workerOptions);
            $this->assertDatabaseEmpty('image_embeddings');

            $this->travel(61)->seconds();
            Artisan::call('queue:work', $workerOptions);
            $this->assertDatabaseHas('image_embeddings', ['image_id' => $image->id, 'status' => 'failed', 'error_code' => 'inference_failed']);
            $this->assertDatabaseHas('failed_jobs', ['connection' => 'redis', 'queue' => $queue]);

            $provider->shouldReceive('embedImage')->once()->andReturn($this->embedding());
            IndexOfferImageJob::dispatch($this->target($image))->onConnection('redis')->onQueue($queue);
            Artisan::call('queue:work', $workerOptions);
            $this->assertDatabaseCount('image_embeddings', 1);
            $this->assertDatabaseHas('image_embeddings', ['image_id' => $image->id, 'status' => 'ready', 'error_code' => null]);
        } finally {
            Queue::connection('redis')->clear($queue);
        }
    }
}
