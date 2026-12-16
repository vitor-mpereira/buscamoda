<?php

namespace App\Modules\Catalog\Actions;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class OfferMediaStorage
{
    /** @return array{object_key: string, checksum: string, mime: string, width: int, height: int} */
    public function store(UploadedFile $file): array
    {
        $content = $file->getContent();
        $size = @getimagesizefromstring($content);
        if ($size === false || ! in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $size[0] < 1 || $size[1] < 1 || $size[0] * $size[1] > 20_000_000) {
            throw ValidationException::withMessages(['image' => 'Envie uma imagem JPEG, PNG ou WebP de até 20 megapixels.']);
        }

        $image = @imagecreatefromstring($content);
        if ($image === false) {
            throw ValidationException::withMessages(['image' => 'Não foi possível ler esta imagem.']);
        }

        if ($size[2] === IMAGETYPE_JPEG) {
            $exif = @exif_read_data($file->getPathname(), 'IFD0');
            $image = $this->orient($image, (int) ($exif['Orientation'] ?? 1));
        }

        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }
        imagealphablending($image, false);
        imagesavealpha($image, true);

        ob_start();
        try {
            $encoded = imagewebp($image, null, 90);
            $bytes = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        if (! $encoded || $bytes === false || $bytes === '') {
            throw new RuntimeException('Não foi possível normalizar a foto do catálogo.');
        }

        $key = 'catalog/offers/'.Str::uuid().'.webp';
        if (! Storage::disk('local')->put($key, $bytes)) {
            throw new RuntimeException('Não foi possível gravar a foto do catálogo.');
        }

        return [
            'object_key' => $key,
            'checksum' => hash('sha256', $bytes),
            'mime' => 'image/webp',
            'width' => imagesx($image),
            'height' => imagesy($image),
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

    private function orient(GdImage $image, int $orientation): GdImage
    {
        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }

        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => 270,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);
        if ($rotated === false) {
            throw ValidationException::withMessages(['image' => 'Não foi possível corrigir a orientação da foto.']);
        }

        return $rotated;
    }
}
