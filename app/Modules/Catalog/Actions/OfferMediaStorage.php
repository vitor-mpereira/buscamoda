<?php

namespace App\Modules\Catalog\Actions;

use App\Support\NormalizeImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class OfferMediaStorage
{
    public function __construct(private NormalizeImage $normalizer) {}

    /** @return array{object_key: string, checksum: string, mime: string, width: int, height: int} */
    public function store(UploadedFile $file): array
    {
        ['bytes' => $bytes, 'width' => $width, 'height' => $height] = $this->normalizer->toWebp($file);

        $key = 'catalog/offers/'.Str::uuid().'.webp';
        if (! Storage::disk('local')->put($key, $bytes)) {
            throw new RuntimeException('Não foi possível gravar a foto do catálogo.');
        }

        return [
            'object_key' => $key,
            'checksum' => hash('sha256', $bytes),
            'mime' => 'image/webp',
            'width' => $width,
            'height' => $height,
        ];
    }

    public function queueDeletion(string $key): void
    {
        if (! str_starts_with($key, 'catalog/offers/')) {
            return;
        }

        DB::table('catalog_media_deletions')->insertOrIgnore(['object_key' => $key]);
        DB::afterCommit(fn () => $this->retryDeletion($key));
    }

    public function discardUpload(string $key): void
    {
        if ($this->retryDeletion($key)) {
            return;
        }

        try {
            $this->queueDeletion($key);
        } catch (Throwable) {
            $this->retryDeletion($key);
        }
    }

    public function retryDeletion(string $key): bool
    {
        try {
            if (str_starts_with($key, 'catalog/offers/') && Storage::disk('local')->delete($key)) {
                DB::table('catalog_media_deletions')->where('object_key', $key)->delete();

                return true;
            }
        } catch (Throwable $exception) {
            Log::warning('Falha na limpeza de foto privada do catálogo.', ['error_type' => $exception::class]);

            return false;
        }

        Log::warning('O armazenamento recusou a limpeza de uma foto privada do catálogo.');

        return false;
    }
}
