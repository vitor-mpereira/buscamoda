<?php

namespace Database\Seeders;

use App\Modules\Catalog\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'blusas' => 'Blusas',
            'vestidos' => 'Vestidos',
            'conjuntos' => 'Conjuntos',
            'calcas' => 'Calças',
            'moda-fitness' => 'Moda fitness',
        ];

        $order = 0;
        foreach ($categories as $slug => $name) {
            Category::firstOrCreate(['slug' => $slug], ['name' => $name, 'sort_order' => $order++]);
        }

        Category::firstOrCreate(['slug' => 'croppeds'], [
            'name' => 'Croppeds',
            'parent_id' => Category::where('slug', 'blusas')->firstOrFail()->getKey(),
        ]);
    }
}
