<?php

namespace Tests\Fakes;

use App\Modules\Search\Application\EmbeddingProvider;
use App\Modules\Search\Application\EmbeddingResult;
use App\Modules\Search\Application\ImageInput;

final class FakeEmbeddingProvider implements EmbeddingProvider
{
    public function embedImage(ImageInput $image): EmbeddingResult
    {
        $vector = array_fill(0, 768, 0.0);
        $vector[0] = 1.0;

        return new EmbeddingResult('fake-encoder', 'test', $vector);
    }
}
