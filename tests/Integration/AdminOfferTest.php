<?php

namespace Tests\Integration;

use App\Models\User;
use App\Modules\Catalog\Actions\OfferPublication;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Offer;
use App\Modules\Catalog\Models\OfferImage;
use App\Modules\Supplier\Models\Supplier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

class AdminOfferTest extends PostgresTestCase
{
    private const API = '/api/v1/admin/offers';

    private function signIn(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'ofertas@example.test', 'password' => 'senha-ficticia-de-teste']);
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin)->withoutVite();
        Storage::fake('local');
    }

    private function supplier(): Supplier
    {
        return Supplier::factory()->create([
            'status' => 'active',
            'authorization_status' => 'authorized',
            'authorized_at' => now()->subDay(),
            'authorization_expires_at' => now()->addDays(60),
        ]);
    }

    private function upload(Offer $offer, UploadedFile $image, ?int $id = null): TestResponse
    {
        return $this->post(self::API.'/'.$offer->id.'/images'.($id === null ? '' : '/'.$id), [
            'image' => $image,
            'origin' => 'termo-privado-de-teste',
            'authorized' => '1',
        ], ['Accept' => 'application/json']);
    }

    private function isVisible(Offer $offer): bool
    {
        return app(OfferPublication::class)->eligible(now())->whereKey($offer->id)->exists();
    }

    public function test_offer_admin_routes_require_permission(): void
    {
        $offer = Offer::factory()->create();
        $image = OfferImage::factory()->for($offer)->create();
        $this->get('/admin/offers')->assertRedirectToRoute('admin.login');
        $this->getJson(self::API.'/'.$offer->id.'/images/'.$image->id)->assertUnauthorized();

        $member = User::create(['name' => 'Membro', 'email' => 'membro-ofertas@example.test', 'password' => 'senha-ficticia-de-teste']);
        $this->actingAs($member)->getJson(self::API)->assertForbidden();
        $this->deleteJson(self::API.'/'.$offer->id)->assertForbidden();
        $this->assertSame('draft', $offer->fresh()->status);
    }

    public function test_published_offer_can_be_found_and_reported_by_a_visitor(): void
    {
        $password = 'senha-ficticia-de-teste';
        $admin = User::create(['name' => 'Admin', 'email' => 'jornada@example.test', 'password' => $password]);
        $admin->forceFill(['role' => 'admin'])->save();
        $this->withoutVite();
        Storage::fake('local');

        $credentials = ['email' => $admin->email, 'password' => $password];
        $this->post('/admin/login', $credentials)->assertRedirectToRoute('admin.suppliers.index');
        $this->postJson(self::API, [
            'supplier_id' => $this->supplier()->id,
            'category_id' => Category::factory()->create()->id,
            'title' => 'Camisa de linho',
            'slug' => 'camisa-de-linho',
        ])->assertCreated();
        $offer = Offer::where('slug', 'camisa-de-linho')->sole();
        $this->upload($offer, UploadedFile::fake()->image('camisa.jpg', 100, 150))->assertCreated();
        $this->postJson(self::API.'/'.$offer->id.'/publish', ['confirmed' => true])->assertOk();
        $this->post('/admin/logout')->assertRedirectToRoute('admin.login');
        $this->assertGuest();

        $this->signInSubscriber();

        $search = $this->getJson('/api/v1/search?q=linho')->assertOk()
            ->assertJsonPath('data.0.slug', $offer->slug);
        $this->get($search->json('data.0.images.0.url'))->assertOk();
        $this->get('/ofertas/'.$offer->slug)->assertOk()->assertSee('<h1>Camisa de linho</h1>', false);
        $this->postJson('/feedback', [
            'type' => 'offer_report', 'offer_slug' => $offer->slug, 'reason_code' => 'availability',
        ])->assertCreated();

        $report = DB::table('feedback')->where('offer_id', $offer->id)->sole();
        $this->post('/sair')->assertRedirectToRoute('member.login');
        $this->post('/admin/login', $credentials)->assertRedirectToRoute('admin.suppliers.index');
        $this->get('/admin/reports')->assertOk()->assertSee('Camisa de linho');
        $this->patch('/admin/reports/'.$report->id, ['status' => 'reviewed'])->assertRedirect('/admin/reports');
        $this->assertDatabaseHas('audit_logs', ['entity_id' => $report->id, 'action' => 'offer_report.moderated']);
        $this->assertDatabaseHas('offers', ['id' => $offer->id, 'status' => 'published']);
    }

    public function test_admin_can_create_publish_confirm_edit_pause_and_archive_offer(): void
    {
        $this->signIn();
        $this->freezeTime();
        $supplier = $this->supplier();
        $category = Category::factory()->create();

        $this->postJson(self::API, [
            'supplier_id' => $supplier->id,
            'category_id' => $category->id,
            'title' => 'Regata de teste',
            'slug' => 'regata-de-teste',
            'external_sku' => 'REG-001',
            'unit_price_cents' => 3490,
            'status' => 'published',
            'observed_at' => '2025-01-01T10:00:00-03:00',
        ])->assertCreated()->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.observed_at', '2025-01-01T13:00:00.000000Z');
        $offer = Offer::where('slug', 'regata-de-teste')->sole();
        $url = self::API.'/'.$offer->id;
        $this->get('/admin/offers?q=Regata')->assertOk()->assertSee('Regata de teste');
        $this->get('/admin/offers/'.$offer->id)->assertOk()->assertSee('Fotos autorizadas');
        $this->postJson($url.'/publish', ['confirmed' => true])->assertUnprocessable()->assertJsonValidationErrors('publication');
        $this->assertFalse($this->isVisible($offer));
        $this->upload($offer, UploadedFile::fake()->image('regata.jpg', 100, 150))->assertCreated();
        $this->postJson($url.'/publish')->assertUnprocessable()->assertJsonValidationErrors('confirmed');
        $this->postJson($url.'/publish', ['confirmed' => true])->assertOk()->assertJsonPath('data.publicly_visible', true);
        $this->assertEquals(now()->addDays(30)->startOfSecond(), $offer->fresh()->expires_at);

        $this->patchJson($url, ['unit_price_cents' => 3990])
            ->assertOk()->assertJsonPath('data.status', 'paused')->assertJsonPath('data.last_confirmed_at', null);
        $this->assertFalse($this->isVisible($offer));
        $this->postJson($url.'/publish', ['confirmed' => true])->assertOk();
        $this->postJson($url.'/pause')->assertOk()->assertJsonPath('data.status', 'paused');
        $this->deleteJson($url)->assertNoContent();
        $this->assertDatabaseHas('offers', ['id' => $offer->id, 'status' => 'archived']);
        $this->assertModelExists($offer->images()->sole());
        $this->assertDatabaseHas('audit_logs', ['entity_id' => $offer->id, 'entity_type' => 'offer', 'action' => 'offer.archived']);
    }

    public function test_validates_and_replaces_private_media_and_pauses_after_last_photo_is_removed(): void
    {
        $this->signIn();
        $offer = Offer::factory()->for($this->supplier())->create();
        $url = self::API.'/'.$offer->id;
        $this->upload($offer, UploadedFile::fake()->createWithContent('disfarce.jpg', 'arquivo inválido'))
            ->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->upload($offer, UploadedFile::fake()->image('grande.jpg')->size(8193))
            ->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->assertDatabaseCount('offer_images', 0);

        $response = $this->upload($offer, UploadedFile::fake()->image('nome-privado.png', 40, 65))
            ->assertCreated()->assertJsonPath('data.mime', 'image/webp')->assertJsonMissingPath('data.object_key')
            ->assertJsonMissingPath('data.origin');
        $id = $response->json('data.id');
        $photo = $offer->images()->findOrFail($id);
        $oldKey = $photo->object_key;
        $disk = Storage::disk('local');
        $disk->assertExists($oldKey);
        $this->assertSame($photo->checksum, hash('sha256', $disk->get($oldKey)));
        $this->assertSame([40, 65], [$photo->width, $photo->height]);
        $content = $this->get($url.'/images/'.$id)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->assertTrue($content->headers->hasCacheControlDirective('no-store'));
        $this->assertStringStartsWith('RIFF', $content->streamedContent());
        $other = Offer::factory()->create();
        $this->getJson(self::API.'/'.$other->id.'/images/'.$id)->assertNotFound();

        $this->postJson($url.'/publish', ['confirmed' => true])->assertOk();
        $this->upload($offer, UploadedFile::fake()->image('substituta.jpg', 60, 80), $id)
            ->assertOk()->assertJsonPath('data.id', $id);
        $replacement = $photo->fresh();
        $this->assertNotSame($oldKey, $replacement->object_key);
        $this->assertNotSame($photo->checksum, $replacement->checksum);
        $disk->assertMissing($oldKey);
        $this->assertTrue($this->isVisible($offer));
        $this->deleteJson($url.'/images/'.$id)->assertNoContent();
        $disk->assertMissing($replacement->object_key);
        $this->assertSame('paused', $offer->fresh()->status);
        $this->assertFalse($this->isVisible($offer));
    }

    public function test_eligibility_stops_at_expiry_and_respects_supplier_and_category(): void
    {
        $this->signIn();
        $at = now()->startOfSecond();
        $this->travelTo($at);
        $supplier = $this->supplier();
        $category = Category::factory()->create();
        $offer = Offer::factory()->for($supplier)->for($category)->create([
            'status' => 'published', 'last_confirmed_at' => $at->copy()->subDay(), 'expires_at' => $at->copy()->addMinute(),
        ]);
        OfferImage::factory()->for($offer)->create(['authorized_at' => $at]);
        $this->assertTrue($this->isVisible($offer));
        $category->update(['active' => false]);
        $this->assertFalse($this->isVisible($offer));
        $category->update(['active' => true]);
        $supplier->forceFill(['authorization_expires_at' => $at])->save();
        $this->assertFalse($this->isVisible($offer));
        $supplier->forceFill(['authorization_expires_at' => null, 'status' => 'suspended'])->save();
        $this->assertFalse($this->isVisible($offer));
        $supplier->forceFill(['status' => 'active'])->save();
        $this->travel(1)->minute();
        $this->assertFalse($this->isVisible($offer));
        $this->assertSame('published', $offer->fresh()->status);
        $this->artisan('catalog:expire-offers')->assertSuccessful();
        $this->artisan('catalog:expire-offers')->assertSuccessful();
        $this->assertSame('paused', $offer->fresh()->status);
        $this->assertDatabaseCount('audit_logs', 1);
        $this->assertDatabaseHas('audit_logs', ['action' => 'offer.expired', 'actor_id' => null, 'entity_id' => $offer->id]);
    }

    public function test_revocation_withdraws_photos_and_renewing_consent_needs_new_photo(): void
    {
        $this->signIn();
        $supplier = $this->supplier();
        $offer = Offer::factory()->for($supplier)->create();
        $url = self::API.'/'.$offer->id;
        $this->upload($offer, UploadedFile::fake()->image('produto.png'))->assertCreated();
        $photo = $offer->images()->sole();
        $this->postJson($url.'/publish', ['confirmed' => true])->assertOk();
        $this->assertTrue($this->isVisible($offer));

        $consent = '/api/v1/admin/suppliers/'.$supplier->id.'/authorization';
        $this->patchJson($consent, ['authorization_status' => 'revoked'])->assertOk();
        $this->assertFalse($this->isVisible($offer));
        $this->assertSame('paused', $offer->fresh()->status);
        $this->assertNull($photo->fresh()->authorized_at);
        Storage::disk('local')->assertMissing($photo->object_key);
        $this->getJson($url.'/images/'.$photo->id)->assertNotFound();
        $this->upload($offer, UploadedFile::fake()->image('outra.png'))->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->assertSame([], Storage::disk('local')->allFiles('catalog/offers'));

        $this->patchJson($consent, ['authorization_status' => 'authorized', 'authorization_reference' => 'nova-autorizacao'])->assertOk();
        $this->postJson($url.'/publish', ['confirmed' => true])->assertUnprocessable()->assertJsonValidationErrors('publication');
        $this->assertFalse($this->isVisible($offer));
    }

    public function test_pending_media_cleanup_is_retried_idempotently(): void
    {
        Storage::fake('local');
        $key = 'catalog/offers/limpeza-teste.webp';
        Storage::disk('local')->put($key, 'foto retirada');
        DB::table('catalog_media_deletions')->insert(['object_key' => $key]);

        $this->artisan('catalog:purge-media')->assertSuccessful();
        $this->artisan('catalog:purge-media')->assertSuccessful();

        Storage::disk('local')->assertMissing($key);
        $this->assertDatabaseCount('catalog_media_deletions', 0);
    }
}
