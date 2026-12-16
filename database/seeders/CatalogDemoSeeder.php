<?php

namespace Database\Seeders;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Offer;
use App\Modules\Catalog\Models\OfferImage;
use App\Modules\Supplier\Models\Supplier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LogicException;
use RuntimeException;

class CatalogDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new LogicException('O catálogo de demonstração só pode ser criado em ambiente local ou de teste.');
        }

        // PNG próprio de um pixel para verificar o vínculo com o armazenamento privado.
        $image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAADElEQVQImWPoNfEEAAJcAQuABxpUAAAAAElFTkSuQmCC', true);
        $objectKey = 'demo/catalog/peca-demo.png';
        if (! Storage::disk('local')->put($objectKey, $image)) {
            throw new RuntimeException('Não foi possível gravar a imagem de demonstração.');
        }

        DB::transaction(function () use ($image, $objectKey): void {
            $this->call(CategorySeeder::class);

            $supplier = Supplier::firstOrCreate(['slug' => 'fornecedor-ficticio-demo'], [
                'name' => 'Fornecedor Fictício (demonstração)',
                'city' => 'São Paulo',
                'state' => 'SP',
            ]);
            $category = Category::where('slug', 'blusas')->firstOrFail();

            $offer = Offer::firstOrCreate(['slug' => 'regata-areia-demo'], [
                'supplier_id' => $supplier->getKey(),
                'category_id' => $category->getKey(),
                'external_sku' => 'DEMO-001',
                'title' => 'Regata areia (demonstração)',
                'unit_price_cents' => 3490,
                'min_order_qty' => 6,
            ]);

            OfferImage::firstOrCreate(['object_key' => $objectKey], [
                'offer_id' => $offer->getKey(),
                'checksum' => hash('sha256', $image),
                'mime' => 'image/png',
                'width' => 1,
                'height' => 1,
                'origin' => 'demo',
            ]);
        });
    }
}
