<?php

namespace Database\Factories;

use App\Modules\Supplier\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Supplier> */
class SupplierFactory extends Factory
{
    protected $model = Supplier::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => 'Fornecedor de teste',
            'slug' => 'fornecedor-teste-'.Str::lower((string) Str::ulid()),
            'city' => 'São Paulo',
            'state' => 'SP',
        ];
    }
}
