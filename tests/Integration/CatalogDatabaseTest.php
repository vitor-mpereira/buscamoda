<?php

namespace Tests\Integration;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Offer;
use App\Modules\Catalog\Models\OfferImage;
use App\Modules\Supplier\Models\Supplier;
use Database\Seeders\CatalogDemoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CatalogDatabaseTest extends TestCase
{
    use RefreshDatabase {
        refreshDatabase as private refreshCatalogDatabase;
    }

    public function refreshDatabase(): void
    {
        $connection = DB::connection();

        if ($connection->getDriverName() !== 'pgsql' || $connection->getDatabaseName() !== 'buscamoda_test') {
            throw new \LogicException('A suíte do catálogo exige o PostgreSQL dedicado buscamoda_test.');
        }

        $this->refreshCatalogDatabase();
    }

    public function test_factories_preserve_catalog_relationships_and_safe_defaults(): void
    {
        $parent = Category::factory()->create();
        $category = Category::factory()->for($parent, 'parent')->create();
        $supplier = Supplier::factory()->create();
        $offer = Offer::factory()->for($supplier)->for($category)->create();
        $second = OfferImage::factory()->for($offer)->create(['sort_order' => 2]);
        $first = OfferImage::factory()->for($offer)->create(['sort_order' => 1]);

        $this->assertTrue($category->parent->is($parent));
        $this->assertTrue($parent->children->first()->is($category));
        $this->assertTrue($supplier->offers->first()->is($offer));
        $this->assertTrue($category->offers->first()->is($offer));
        $this->assertTrue($first->offer->is($offer));
        $this->assertSame([$first->id, $second->id], $offer->images->modelKeys());
        $this->assertSame('pending', $offer->supplier->authorization_status);
        $this->assertSame('draft', $offer->status);
        $this->assertSame('unknown', $offer->availability);
        $this->assertNull($offer->unit_price_cents);
        $this->assertNull($offer->min_order_qty);
        $this->assertNull($first->authorized_at);
    }

    /** @return array<string, array{string, int|string, string}> */
    public static function invalidCommercialValues(): array
    {
        return [
            'preço negativo' => ['unit_price_cents', -1, 'offers_price_check'],
            'mínimo zero' => ['min_order_qty', 0, 'offers_min_order_check'],
            'mínimo negativo' => ['min_order_qty', -1, 'offers_min_order_check'],
            'moeda inválida' => ['currency', 'USD', 'offers_currency_check'],
            'estoque inválido' => ['availability', 'invented', 'offers_availability_check'],
            'estado inválido' => ['status', 'invented', 'offers_status_check'],
        ];
    }

    #[DataProvider('invalidCommercialValues')]
    public function test_postgres_rejects_invalid_commercial_values(string $field, int|string $value, string $constraint): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23514');
        $this->expectExceptionMessage($constraint);

        Offer::factory()->create([$field => $value]);
    }

    public function test_postgres_allows_matching_skus_across_suppliers_and_null_skus(): void
    {
        $first = Offer::factory()->create(['external_sku' => 'ABC']);
        Offer::factory()->create(['external_sku' => 'ABC']);
        Offer::factory()->count(2)->for($first->supplier)->create();

        $this->assertDatabaseCount('offers', 4);
    }

    public function test_postgres_rejects_repeated_sku_within_the_supplier(): void
    {
        $first = Offer::factory()->create(['external_sku' => 'ABC']);
        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23505');
        $this->expectExceptionMessage('offers_supplier_id_external_sku_unique');

        Offer::factory()->for($first->supplier)->create(['external_sku' => 'ABC']);
    }

    public function test_postgres_rejects_deleting_a_supplier_with_offers(): void
    {
        $offer = Offer::factory()->create();
        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23503');

        $offer->supplier->delete();
    }

    public function test_demo_seed_can_run_twice_and_keeps_offers_in_draft(): void
    {
        Storage::fake('local');
        $this->seed(CatalogDemoSeeder::class);
        $this->seed(CatalogDemoSeeder::class);

        $this->assertDatabaseCount('categories', 6);
        $this->assertDatabaseCount('suppliers', 1);
        $this->assertDatabaseCount('offers', 1);
        $this->assertDatabaseCount('offer_images', 1);

        $offer = Offer::where('slug', 'regata-areia-demo')->firstOrFail();
        $this->assertSame('draft', $offer->status);
        $this->assertSame('unknown', $offer->availability);
        $this->assertSame('pending', $offer->supplier->authorization_status);
        $this->assertNull($offer->supplier->official_contact);
        $image = $offer->images()->sole();
        $this->assertNull($image->authorized_at);
        Storage::disk('local')->assertExists($image->object_key);
        $this->assertSame($image->checksum, hash('sha256', Storage::disk('local')->get($image->object_key)));
    }
}
