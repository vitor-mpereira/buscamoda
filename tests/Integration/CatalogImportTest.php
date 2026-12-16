<?php

namespace Tests\Integration;

use App\Models\User;
use App\Modules\Catalog\Import\Models\CatalogImport;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Offer;
use App\Modules\Catalog\Models\OfferImage;
use App\Modules\Supplier\Models\Supplier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

class CatalogImportTest extends PostgresTestCase
{
    private const API = '/api/v1/admin/imports';

    private const COLUMNS = [
        'external_sku', 'title', 'category_slug', 'description', 'color', 'material', 'size_info',
        'unit_price_cents', 'min_order_qty', 'availability', 'observed_at', 'image_reference', 'source_url',
    ];

    private function signIn(): Supplier
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'importacoes@example.test', 'password' => 'senha-ficticia-de-teste']);
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin)->withoutVite();
        Storage::fake('local');
        Category::factory()->create(['slug' => 'blusas']);

        return Supplier::factory()->create([
            'status' => 'active', 'authorization_status' => 'authorized', 'authorized_at' => now()->subDay(),
        ]);
    }

    private function send(Supplier $supplier, string $csv, bool $allowUnkeyed = false): TestResponse
    {
        return $this->post(self::API, [
            'supplier_id' => $supplier->id,
            'allow_unkeyed' => $allowUnkeyed ? '1' : '0',
            'csv' => UploadedFile::fake()->createWithContent('catalogo.csv', $csv),
        ], ['Accept' => 'application/json']);
    }

    /** @param array<string, mixed> ...$rows */
    private function csv(array ...$rows): string
    {
        $stream = fopen('php://memory', 'r+');
        $this->assertNotFalse($stream);
        fputcsv($stream, self::COLUMNS, ',', '"', '', "\r\n");
        foreach ($rows as $row) {
            $row += [
                'title' => 'Regata de teste', 'category_slug' => 'blusas', 'unit_price_cents' => '3490',
                'min_order_qty' => '6', 'availability' => 'unknown', 'observed_at' => '2025-01-01T10:00:00-03:00',
            ];
            fputcsv($stream, array_map(fn (string $column) => $row[$column] ?? null, self::COLUMNS), ',', '"', '', "\r\n");
        }
        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);
        $this->assertNotFalse($content);

        return $content;
    }

    public function test_mixed_csv_preserves_quoted_text_reports_physical_lines_and_is_idempotent(): void
    {
        $supplier = $this->signIn();
        $content = "\xEF\xBB\xBF".$this->csv(
            ['external_sku' => '0001', 'title' => 'Blusa café', 'description' => "Modelo \"Único\", manga curta\nGrade P ao G"],
            ['external_sku' => '0002', 'unit_price_cents' => '-1', 'min_order_qty' => '0'],
        );
        $response = $this->send($supplier, $content)->assertOk()
            ->assertJsonPath('data.status', 'partial')->assertJsonPath('data.totals.created', 1)
            ->assertJsonPath('data.results.0.line', 2)->assertJsonPath('data.results.1.line', 4)
            ->assertJsonStructure(['data' => ['results' => [1 => ['errors' => ['unit_price_cents', 'min_order_qty']]]]])
            ->assertJsonMissingPath('data.storage_key')->assertJsonMissingPath('data.idempotency_key');
        $id = $response->json('data.id');
        $offer = Offer::sole();
        $this->assertSame('0001', $offer->external_sku);
        $this->assertSame("Modelo \"Único\", manga curta\nGrade P ao G", $offer->description);
        $this->assertSame('draft', $offer->status);
        $this->assertNull($offer->last_confirmed_at);
        $this->assertSame('2025-01-01T13:00:00.000000Z', $offer->observed_at->toISOString());
        Storage::disk('local')->assertExists(CatalogImport::sole()->storage_key);

        $this->send($supplier, $content)->assertOk()->assertJsonPath('data.id', $id)->assertJsonPath('data.attempts', 1);
        $this->assertDatabaseCount('offers', 1);
        $this->assertDatabaseCount('catalog_imports', 1);
        $this->get('/admin/imports')->assertOk()->assertSee('Baixar modelo CSV');
        $this->get('/admin/imports/modelo')->assertDownload('modelo-catalogo.csv');
        $this->get('/admin/imports/'.$id)->assertOk()->assertSee('Reprocessar pendências');
        $report = $this->get(self::API.'/'.$id.'/report')->assertOk()->streamedContent();
        $this->assertStringContainsString('4,Rejeitada,unit_price_cents', $report);
        $this->assertStringNotContainsString('Blusa café', $report);
    }

    public function test_retry_reprocesses_only_rejected_rows_and_preserves_accepted_rows(): void
    {
        $supplier = $this->signIn();
        $id = $this->send($supplier, $this->csv(
            ['external_sku' => '1'], ['external_sku' => '2', 'category_slug' => 'vestidos'],
        ))->assertOk()->assertJsonPath('data.status', 'partial')->json('data.id');
        Offer::where('external_sku', '1')->sole()->update(['title' => 'Título corrigido pela equipe']);
        Category::factory()->create(['slug' => 'vestidos']);

        $this->postJson(self::API.'/'.$id.'/retry')->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.attempts', 2)
            ->assertJsonPath('data.totals.created', 2);
        $this->assertDatabaseHas('offers', ['external_sku' => '1', 'title' => 'Título corrigido pela equipe']);
        $this->assertDatabaseCount('offers', 2);
        $this->postJson(self::API.'/'.$id.'/retry')->assertOk()->assertJsonPath('data.attempts', 2);
    }

    public function test_sku_upsert_stays_within_supplier_and_pauses_changed_published_offers(): void
    {
        $supplier = $this->signIn();
        $another = Supplier::factory()->create();
        $otherOffer = Offer::factory()->for($another)->create(['external_sku' => '42']);
        $current = Offer::factory()->for($supplier)->create(['external_sku' => '42', 'status' => 'published']);
        $content = $this->csv(['external_sku' => '42', 'title' => 'Nova versão', 'min_order_qty' => null]);

        $this->send($supplier, $content)->assertOk()->assertJsonPath('data.totals.updated', 1)
            ->assertJsonPath('data.results.0.offer_id', $current->id);
        $this->assertDatabaseHas('offers', ['id' => $current->id, 'title' => 'Nova versão', 'status' => 'paused', 'min_order_qty' => null]);
        $this->assertSame($otherOffer->title, $otherOffer->fresh()->title);
        $this->assertDatabaseCount('offers', 2);
        // Outro arquivo com os mesmos dados normalizados não recria a oferta.
        $this->send($supplier, "\xEF\xBB\xBF".$content)->assertOk()->assertJsonPath('data.totals.unchanged', 1);
    }

    public function test_unkeyed_rows_require_confirmation_and_generated_code_survives_edits(): void
    {
        $supplier = $this->signIn();
        $content = $this->csv(['title' => 'Sem SKU']);
        $this->send($supplier, $content)->assertOk()->assertJsonPath('data.status', 'failed');
        $this->assertDatabaseCount('offers', 0);
        $response = $this->send($supplier, $content, true)->assertOk()->assertJsonPath('data.status', 'completed');
        $code = $response->json('data.results.0.import_code');
        $this->assertStringStartsWith('~BM-', $code);
        $this->send($supplier, $content, true)->assertOk()->assertJsonPath('data.id', $response->json('data.id'));

        $this->send($supplier, $this->csv(['external_sku' => $code, 'title' => 'Sem SKU corrigida']))
            ->assertOk()->assertJsonPath('data.totals.updated', 1)->assertJsonPath('data.results.0.import_code', $code);
        $this->assertDatabaseHas('offers', ['external_sku' => null, 'import_code' => $code, 'title' => 'Sem SKU corrigida']);
        $this->assertDatabaseCount('offers', 1);
    }

    public function test_csv_rejects_duplicate_codes_bad_headers_wrong_encoding_and_oversized_batches(): void
    {
        $supplier = $this->signIn();
        $this->send($supplier, $this->csv(['external_sku' => '12'], ['external_sku' => '12', 'title' => 'Duplicada']))
            ->assertOk()->assertJsonPath('data.totals.rejected', 2);
        $this->send($supplier, "title,category_slug\nUma,blusas\n")->assertOk()->assertJsonPath('data.batch_error.line', 1);
        $this->send($supplier, "\xFF")->assertOk()->assertJsonPath('data.batch_error.line', 1);
        $this->send($supplier, implode(',', self::COLUMNS)."\r\n123,\"Texto sem fechamento\r\n")
            ->assertOk()->assertJsonPath('data.status', 'failed')->assertJsonPath('data.batch_error.line', 2);
        $this->send($supplier, $this->csv(...array_fill(0, 201, ['external_sku' => '1'])))
            ->assertOk()->assertJsonPath('data.status', 'failed')->assertJsonPath('data.batch_error.line', 202);
        $this->assertDatabaseCount('offers', 0);
    }

    public function test_requires_permission_and_current_supplier_authorization(): void
    {
        $supplier = $this->signIn();
        $content = $this->csv(['external_sku' => '1', 'category_slug' => 'pendente']);
        $id = $this->send($supplier, $content)->assertOk()->assertJsonPath('data.status', 'failed')->json('data.id');
        $supplier->forceFill(['authorization_status' => 'revoked'])->save();
        Category::factory()->create(['slug' => 'pendente']);
        $this->postJson(self::API.'/'.$id.'/retry')->assertUnprocessable()->assertJsonValidationErrors('supplier_id');
        $this->send($supplier, $this->csv(['external_sku' => '2']))->assertUnprocessable()->assertJsonValidationErrors('supplier_id');
        $this->assertDatabaseCount('catalog_imports', 1);
        $this->assertDatabaseCount('offers', 0);
        $member = User::create(['name' => 'Pessoa', 'email' => 'membro-import@example.test', 'password' => 'senha-ficticia-de-teste']);
        $this->actingAs($member)->getJson(self::API.'/'.$id.'/report')->assertForbidden();
    }

    public function test_accepts_only_an_existing_authorized_photo_bound_to_the_offer(): void
    {
        $supplier = $this->signIn();
        $offer = Offer::factory()->for($supplier)->create(['external_sku' => 'COM-FOTO']);
        $image = OfferImage::factory()->for($offer)->create(['authorized_at' => now()->subMinute()]);

        $this->send($supplier, $this->csv(
            ['external_sku' => 'COM-FOTO', 'image_reference' => 'foto:'.$image->id],
            ['external_sku' => 'OUTRA', 'image_reference' => 'foto:'.$image->id],
            ['external_sku' => 'REMOTA', 'image_reference' => 'https://example.test/foto.png'],
        ))->assertOk()->assertJsonPath('data.totals.updated', 1)->assertJsonPath('data.totals.rejected', 2);
        $this->assertDatabaseCount('offer_images', 1);
        $this->assertDatabaseCount('offers', 1);
    }
}
