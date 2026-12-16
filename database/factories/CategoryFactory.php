<?php

namespace Database\Factories;

use App\Modules\Catalog\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Category> */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => 'Categoria de teste',
            'slug' => 'categoria-teste-'.Str::lower((string) Str::ulid()),
            'active' => true,
            'sort_order' => 0,
        ];
    }
}
