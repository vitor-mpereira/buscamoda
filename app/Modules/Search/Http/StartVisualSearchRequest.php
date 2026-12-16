<?php

namespace App\Modules\Search\Http;

use App\Modules\Search\Application\ImageInput;
use Illuminate\Foundation\Http\FormRequest;

final class StartVisualSearchRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $maxBytes = max(1, min(ImageInput::MAX_BYTES, config()->integer('visual_search.max_bytes')));

        return ['image' => ['required', 'file', 'mimes:jpeg,jpg,png,webp', 'max:'.($maxBytes / 1024)]];
    }
}
