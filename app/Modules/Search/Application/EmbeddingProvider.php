<?php

namespace App\Modules\Search\Application;

interface EmbeddingProvider
{
    public function embedImage(ImageInput $image): EmbeddingResult;
}
