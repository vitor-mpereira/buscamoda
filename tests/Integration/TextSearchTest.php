<?php

namespace Tests\Integration;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Offer;
use App\Modules\Catalog\Models\OfferImage;
use App\Modules\Supplier\Models\Supplier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

class TextSearchTest extends PostgresTestCase
{
    private const SEARCH = '/api/v1/search';

    protected function setUp(): void
    {
        parent::setUp();
        $this->signInSubscriber();
    }

    /** @param array<string, mixed> $attributes */
    private function supplier(array $attributes = []): Supplier
    {
        return Supplier::factory()->create($attributes + [
            'status' => 'active',
            'authorization_status' => 'authorized',
            'authorized_at' => now()->subDay(),
            'authorization_expires_at' => now()->addDays(5),
        ]);
    }

    /** @param array<string, mixed> $attributes */
    private function offer(array $attributes = [], bool $withImage = true): Offer
    {
        $attributes['supplier_id'] ??= $this->supplier()->id;
        $attributes += [
            'status' => 'published',
            'last_confirmed_at' => now()->subHour(),
            'expires_at' => now()->addDays(2),
        ];
        $offer = Offer::factory()->create($attributes);
        if ($withImage) {
            OfferImage::factory()->for($offer)->create(['authorized_at' => now()->subHour()]);
        }

        return $offer;
    }

    /** @param array<string, mixed> $criteria */
    private function search(array $criteria = []): TestResponse
    {
        return $this->getJson(self::SEARCH.'?'.http_build_query($criteria));
    }

    public function test_portuguese_query_is_accent_insensitive_and_prioritizes_title(): void
    {
        $strong = $this->offer(['title' => 'Calça de linho', 'last_confirmed_at' => now()->subDay()]);
        $weak = $this->offer(['title' => 'Peça feminina', 'description' => 'Calça de linho com corte reto']);
        $this->offer(['title' => 'Calça jeans']);

        foreach (['calça linho', 'CALCA LINHO', "calc\u{0327}a linho"] as $query) {
            $this->search(['q' => $query])
                ->assertOk()->assertJsonPath('meta.total', 2)
                ->assertJsonPath('data.0.id', $strong->id)->assertJsonPath('data.1.id', $weak->id);
        }
        $this->search(['q' => 'de'])->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_text_search_does_not_contact_unavailable_vision_service(): void
    {
        config(['vision.internal_url' => 'http://vision:8000', 'vision.internal_token' => 'test-token']);
        Http::fake(['http://vision:8000/*' => Http::failedConnection()]);
        $offer = $this->offer(['title' => 'Camisa de linho']);

        $this->search(['q' => 'linho'])->assertOk()->assertJsonPath('data.0.id', $offer->id);

        Http::assertNothingSent();
    }

    public function test_category_supplier_and_material_can_be_searched(): void
    {
        $supplier = $this->supplier(['name' => 'Confecção Aurora']);
        $category = Category::factory()->create(['name' => 'Bermudas']);
        $offer = $this->offer(['supplier_id' => $supplier->id, 'category_id' => $category->id, 'title' => 'Modelo Praia', 'material' => 'Algodão']);
        foreach (['bermuda', 'confeccao aurora', 'praia algodao'] as $term) {
            $this->search(['q' => $term])->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $offer->id);
        }
        $category->update(['name' => 'Calções']);
        $this->search(['q' => 'bermuda'])->assertOk()->assertJsonCount(0, 'data');
        $this->search(['q' => 'calcoes'])->assertOk()->assertJsonPath('data.0.id', $offer->id);
    }

    public function test_excludes_expired_draft_revoked_and_other_ineligible_offers(): void
    {
        $this->freezeTime();
        $visible = $this->offer(['title' => 'Regata linho natural', 'unit_price_cents' => 3490]);
        $this->offer(['title' => 'Regata linho vencida', 'expires_at' => now()]);
        $this->offer(['title' => 'Regata linho rascunho', 'status' => 'draft']);
        $this->offer(['title' => 'Regata linho pausada', 'status' => 'paused']);
        $this->offer(['title' => 'Regata linho arquivada', 'status' => 'archived']);
        $revoked = $this->supplier(['authorization_status' => 'revoked']);
        $this->offer(['title' => 'Regata linho revogada', 'supplier_id' => $revoked->id]);
        $expired = $this->supplier(['authorization_expires_at' => now()]);
        $this->offer(['title' => 'Regata linho autorização vencida', 'supplier_id' => $expired->id]);
        $inactive = Category::factory()->create(['active' => false]);
        $this->offer(['title' => 'Regata linho categoria inativa', 'category_id' => $inactive->id]);
        $this->offer(['title' => 'Regata linho sem foto'], withImage: false);

        $this->search(['q' => 'regata linho'])
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $visible->id)
            ->assertJsonPath('data.0.unit_price_cents', 3490)->assertJsonPath('data.0.currency', 'BRL')
            ->assertJsonPath('data.0.last_confirmed_at', $visible->last_confirmed_at->toISOString());
        $this->search()->assertOk()->assertJsonPath('meta.total', 1);
    }

    public function test_combines_filter_groups_and_excludes_unknown_numeric_values(): void
    {
        $sp = $this->supplier(['city' => 'São Paulo', 'state' => 'SP', 'neighborhood' => 'Brás']);
        $go = $this->supplier(['city' => 'Goiânia', 'state' => 'GO', 'neighborhood' => 'Centro']);
        $wrongNeighborhood = $this->supplier(['city' => 'São Paulo', 'state' => 'SP', 'neighborhood' => 'Bom Retiro']);
        $blusas = Category::factory()->create(['slug' => 'blusas']);
        $vestidos = Category::factory()->create(['slug' => 'vestidos']);
        $otherCategory = Category::factory()->create(['slug' => 'calcas']);
        $base = ['title' => 'Peça de linho', 'unit_price_cents' => 4000, 'min_order_qty' => 6, 'availability' => 'available'];
        $first = $this->offer(['supplier_id' => $sp->id, 'category_id' => $blusas->id, 'unit_price_cents' => 3200] + $base);
        $second = $this->offer(['supplier_id' => $go->id, 'category_id' => $vestidos->id] + $base);
        $this->offer(['supplier_id' => $wrongNeighborhood->id, 'category_id' => $vestidos->id] + $base);
        $this->offer(['supplier_id' => $sp->id, 'category_id' => $otherCategory->id] + $base);
        $this->offer(['supplier_id' => $sp->id, 'category_id' => $blusas->id, 'min_order_qty' => null] + $base);
        $this->offer(['supplier_id' => $sp->id, 'category_id' => $blusas->id, 'min_order_qty' => 7] + $base);
        $this->offer(['supplier_id' => $sp->id, 'category_id' => $blusas->id, 'unit_price_cents' => null] + $base);
        $this->offer(['supplier_id' => $sp->id, 'category_id' => $blusas->id, 'availability' => 'unknown'] + $base);

        $this->search([
            'q' => 'linho',
            'category' => ['blusas', 'vestidos'],
            'state' => ['SP', 'GO'],
            'city' => ['sao paulo', 'GOIANIA'],
            'neighborhood' => ['bras', 'CENTRO'],
            'price_min_cents' => 3200,
            'price_max_cents' => 4000,
            'max_min_order_qty' => 6,
            'availability' => 'available',
            'sort' => 'price_asc',
        ])->assertOk()->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', $first->id)->assertJsonPath('data.1.id', $second->id);
    }

    public function test_price_and_recent_ordering_handle_nulls_and_break_ties_by_id(): void
    {
        $this->freezeTime();
        $low = $this->offer(['title' => 'Conjunto A', 'unit_price_cents' => 1000]);
        $tie = $this->offer(['title' => 'Conjunto B', 'unit_price_cents' => 1000]);
        $high = $this->offer(['title' => 'Conjunto C', 'unit_price_cents' => 4300]);
        $unknown = $this->offer(['title' => 'Conjunto D', 'unit_price_cents' => null, 'last_confirmed_at' => now()]);
        $first = $this->search(['q' => 'conjunto', 'sort' => 'price_asc', 'per_page' => 2])
            ->assertOk()->assertJsonPath('meta.total', 4)->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.page', 1)->assertJsonPath('data.0.id', $tie->id)->assertJsonPath('data.1.id', $low->id);
        $this->assertStringContainsString('sort=price_asc', $first->json('links.next'));
        $this->getJson($first->json('links.next'))->assertOk()->assertJsonPath('meta.page', 2)
            ->assertJsonPath('data.0.id', $high->id)->assertJsonPath('data.1.id', $unknown->id)->assertJsonPath('links.next', null);
        $this->search(['sort' => 'price_desc'])->assertOk()
            ->assertJsonPath('data.0.id', $high->id)->assertJsonPath('data.3.id', $unknown->id);
        $this->search(['sort' => 'recent'])->assertOk()->assertJsonPath('data.0.id', $unknown->id);
    }

    public function test_only_public_eligible_photos_are_available_and_metadata_is_redacted(): void
    {
        Storage::fake('local');
        $supplier = $this->supplier(['authorization_reference' => 'referencia-privada', 'official_contact' => 'privado@example.test']);
        $offer = $this->offer(['supplier_id' => $supplier->id], withImage: false);
        $image = OfferImage::factory()->for($offer)->create(['authorized_at' => now()->subDay(), 'sort_order' => 3]);
        $primary = OfferImage::factory()->for($offer)->create(['authorized_at' => now()->subDay(), 'sort_order' => 1]);
        OfferImage::factory()->for($offer)->create(['authorized_at' => null, 'sort_order' => 0]);
        Storage::disk('local')->put($primary->object_key, UploadedFile::fake()->image('teste.png')->getContent());

        $response = $this->search()->assertOk()->assertJsonCount(1, 'data.0.images')
            ->assertJsonMissingPath('data.0.supplier.authorization_reference')
            ->assertJsonMissingPath('data.0.supplier.official_contact')->assertJsonMissingPath('data.0.images.0.object_key');
        $url = $response->json('data.0.images.0.url');
        $this->assertStringEndsWith('/images/'.$primary->id, $url);
        $photo = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertTrue($photo->headers->hasCacheControlDirective('no-store'));
        $other = $this->offer();
        $this->getJson(route('api.catalog.offer-image', ['offer' => $other->slug, 'image' => $image->id]))->assertNotFound();
        $supplier->forceFill(['authorization_status' => 'revoked'])->save();
        $this->getJson($url)->assertNotFound();
        $this->search()->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $other->id);
    }

    public function test_rejects_bad_filters_and_limits_requests(): void
    {
        $this->search([
            'category' => ['chave' => 'vestidos'], 'state' => ['invalido'], 'city' => 'São Paulo', 'sort' => 'name',
            'price_min_cents' => 4000, 'price_max_cents' => 2000, 'max_min_order_qty' => 0,
            'per_page' => 49, 'page' => 0,
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'category', 'state.0', 'city', 'sort', 'price_max_cents', 'max_min_order_qty', 'per_page', 'page',
        ]);
        $this->search(['q' => "regata\0azul"])->assertUnprocessable()->assertJsonValidationErrors('q');

        config(['catalog.text_search_per_minute' => 2]);
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.42']);
        $this->search()->assertOk();
        $this->search()->assertOk();
        $limited = $this->search()->assertTooManyRequests();
        $this->assertTrue($limited->headers->has('Retry-After'));
    }
}
