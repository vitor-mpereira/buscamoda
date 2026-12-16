<?php

namespace App\Modules\Search\Application;

use InvalidArgumentException;

final readonly class ImageInput
{
    public const MAX_BYTES = 8 * 1024 * 1024;

    public function __construct(public string $bytes, public string $mime)
    {
        if ($bytes === '' || strlen($bytes) > self::MAX_BYTES) {
            throw new InvalidArgumentException('A imagem deve ter entre 1 byte e 8 MiB.');
        }

        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new InvalidArgumentException('O formato da imagem deve ser JPEG, PNG ou WebP.');
        }
    }
}
