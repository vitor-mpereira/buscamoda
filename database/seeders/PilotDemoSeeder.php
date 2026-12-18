<?php

namespace Database\Seeders;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Offer;
use App\Modules\Catalog\Models\OfferImage;
use App\Modules\Supplier\Models\Supplier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use LogicException;
use RuntimeException;

class PilotDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new LogicException('A simulação do piloto só pode rodar localmente ou em testes.');
        }

        $pieces = [
            ['Camiseta terracota', 'blusas', 'Terracota', 'Algodão', 2990, 0xB85C47],
            ['Blusa azul-marinho', 'blusas', 'Azul-marinho', 'Viscose', 3890, 0x273E65],
            ['Blusa verde oliva', 'blusas', 'Verde oliva', 'Linho', 4790, 0x64734D],
            ['Cropped rosa', 'croppeds', 'Rosa', 'Algodão', 2690, 0xB76582],
            ['Cropped lilás', 'croppeds', 'Lilás', 'Malha', 2790, 0x8166A3],
            ['Vestido midi verde', 'vestidos', 'Verde', 'Viscose', 6990, 0x37765D],
            ['Vestido midi vinho', 'vestidos', 'Vinho', 'Linho', 7990, 0x733A50],
            ['Calça jeans reta', 'calcas', 'Azul', 'Jeans', 7490, 0x466A94],
            ['Calça pantalona areia', 'calcas', 'Areia', 'Linho', 6590, 0xB89C75],
            ['Legging preta', 'moda-fitness', 'Preto', 'Poliamida', 4590, 0x30313A],
        ];

        DB::transaction(function () use ($pieces): void {
            $this->call(CategorySeeder::class);
            $now = now();
            $supplier = Supplier::updateOrCreate(['slug' => 'simulacao-piloto'], [
                'name' => 'Fornecedor fictício do piloto',
                'description' => 'Catálogo simulado para testes locais. As peças não estão à venda.',
                'city' => 'São Paulo',
                'state' => 'SP',
                'status' => 'active',
                'authorization_status' => 'authorized',
                'authorized_at' => $now,
                'authorization_reference' => 'SIMULAÇÃO LOCAL',
            ]);

            foreach ($pieces as [$title, $category, $color, $material, $price, $rgb]) {
                $slug = 'piloto-demo-'.Str::slug($title);
                $offer = Offer::updateOrCreate(['slug' => $slug], [
                    'supplier_id' => $supplier->id,
                    'category_id' => Category::where('slug', $category)->firstOrFail()->id,
                    'title' => $title.' (simulação)',
                    'description' => 'Peça fictícia com ilustração para o ensaio do piloto.',
                    'color' => $color,
                    'material' => $material,
                    'unit_price_cents' => $price,
                    'min_order_qty' => 6,
                    'availability' => 'available',
                    'status' => 'published',
                    'last_confirmed_at' => $now,
                    'expires_at' => $now->copy()->addDays(30),
                ]);

                $image = $this->illustration($category, $rgb);
                $key = 'demo/pilot/'.$slug.'.png';
                if (! Storage::disk('local')->put($key, $image)) {
                    throw new RuntimeException('Não foi possível gravar a ilustração do piloto.');
                }

                OfferImage::updateOrCreate(['object_key' => $key], [
                    'offer_id' => $offer->id,
                    'checksum' => hash('sha256', $image),
                    'mime' => 'image/png',
                    'width' => 360,
                    'height' => 450,
                    'origin' => 'Ilustração gerada para simulação local',
                    'authorized_at' => $now,
                ]);
            }
        });
    }

    private function illustration(string $category, int $color): string
    {
        $canvas = imagecreatetruecolor(360, 450);
        if ($canvas === false) {
            throw new RuntimeException('Não foi possível criar a ilustração.');
        }

        imagefill($canvas, 0, 0, 0xF1EBE4);
        $points = match ($category) {
            'vestidos' => [125, 68, 153, 68, 180, 105, 207, 68, 235, 68, 220, 175, 275, 370, 85, 370, 140, 175],
            'calcas', 'moda-fitness' => [116, 68, 244, 68, 258, 376, 198, 376, 180, 192, 162, 376, 102, 376],
            'croppeds' => [126, 116, 155, 110, 180, 135, 205, 110, 234, 116, 275, 157, 248, 191, 227, 178, 227, 270, 133, 270, 133, 178, 112, 191, 85, 157],
            default => [120, 83, 151, 76, 180, 105, 209, 76, 240, 83, 293, 131, 265, 178, 235, 159, 235, 352, 125, 352, 125, 159, 95, 178, 67, 131],
        };
        imagefilledpolygon($canvas, $points, $color);
        imagestring($canvas, 3, 15, 420, 'SIMULACAO LOCAL', 0x4E4945);

        ob_start();
        imagepng($canvas);

        return (string) ob_get_clean();
    }
}
