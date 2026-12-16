<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class NormalizeImage
{
    /** @return array{bytes: string, width: int, height: int} */
    public function toWebp(UploadedFile $file): array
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
            throw new RuntimeException('Não foi possível normalizar a imagem.');
        }

        return ['bytes' => $bytes, 'width' => imagesx($image), 'height' => imagesy($image)];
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
