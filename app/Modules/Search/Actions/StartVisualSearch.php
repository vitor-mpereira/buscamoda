<?php

namespace App\Modules\Search\Actions;

use App\Modules\Search\Application\ImageInput;
use App\Modules\Search\Jobs\ProcessVisualSearch;
use App\Modules\Search\Models\VisualSearch;
use App\Support\NormalizeImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

final class StartVisualSearch
{
    public function __construct(private NormalizeImage $normalizer) {}

    public function start(string $ownerHash, UploadedFile $file): ?VisualSearch
    {
        // The upload route holds the session lock while checking and creating active searches.
        if (VisualSearch::query()->active()->where('owner_hash', $ownerHash)->count() >= config()->integer('visual_search.active_per_session')) {
            return null;
        }

        $bytes = $this->normalizer->toWebp($file)['bytes'];
        if (strlen($bytes) > ImageInput::MAX_BYTES) {
            throw ValidationException::withMessages(['image' => 'A imagem normalizada excede o limite de 8 MiB.']);
        }

        $search = new VisualSearch;
        $id = $search->newUniqueId();
        $key = "{$id}.webp";
        $search->fill([
            'id' => $id,
            'owner_hash' => $ownerHash,
            'temporary_object_key' => $key,
            'status' => 'pending',
            'model_key' => config()->string('vision.model_key'),
            'model_version' => config()->string('vision.model_version'),
            'expires_at' => now()->addHours(max(1, min(24, config()->integer('visual_search.ttl_hours')))),
        ])->save();

        try {
            if (! Storage::disk('visual_queries')->put($key, $bytes, 'private')) {
                throw new RuntimeException('Falha ao gravar a imagem temporária.');
            }
            Bus::dispatch(new ProcessVisualSearch($id));
        } catch (Throwable $exception) {
            VisualSearch::query()->active()->whereKey($id)->update(['status' => 'failed']);
            Log::warning('Falha ao iniciar a busca visual.', ['error_type' => $exception::class]);
        }

        return $search->refresh();
    }
}
