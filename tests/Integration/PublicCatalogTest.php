<?php

namespace Tests\Integration;

use App\Models\User;
use App\Modules\Catalog\Models\Offer;
use App\Modules\Catalog\Models\OfferImage;
use App\Modules\Supplier\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;

class PublicCatalogTest extends PostgresTestCase
{
    public function test_metrics_show_aggregate_activity_only_to_admins(): void
    {
        $offer = $this->offer();
        $this->getJson('/api/v1/search')->assertOk();
        $this->getJson('/api/v1/search?page=2')->assertOk();
        $this->get('/ofertas/'.$offer->slug)->assertOk();
        $this->post('/eventos/contato')->assertNoContent();
        $this->postJson('/feedback', ['type' => 'search', 'useful' => true])->assertCreated();
        $this->assertDatabaseCount('analytics_events', 5);
        $this->assertDatabaseHas('analytics_events', ['event' => 'search_completed', 'search_type' => 'text', 'result_count' => 1]);
        $this->getJson('/admin/metrics')->assertUnauthorized();

        $admin = User::create(['name' => 'Admin', 'email' => 'metricas@example.test', 'password' => 'senha-ficticia-de-teste']);
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin)->withoutVite()->get('/admin/metrics')
            ->assertOk()->assertSee('100,0% das avaliações')->assertSee('1 de 1');
    }

    public function test_public_seo_excludes_search_and_ineligible_catalog_entries(): void
    {
        $this->withoutVite();
        $visible = $this->offer(offer: ['title' => 'Regata do catálogo']);
        $expired = $this->offer(offer: ['expires_at' => now()->subDay()]);
        config(['app.public_indexing' => false, 'app.url' => 'https://catalogo.example.test']);
        $this->get('/robots.txt')->assertOk()->assertDontSee('Sitemap:');
        $this->get('/sitemap.xml')->assertNotFound();
        $this->get('/ofertas/'.$visible->slug)->assertOk()->assertSee('content="noindex"', false);

        config(['app.public_indexing' => true]);
        $this->get('/robots.txt')->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Sitemap: https://catalogo.example.test/sitemap.xml');
        $offerUrl = 'https://catalogo.example.test/ofertas/'.$visible->slug;
        $this->get('/ofertas/'.$visible->slug)->assertOk()
            ->assertSee('<h1>Regata do catálogo</h1>', false)
            ->assertSee('content="index, follow"', false)
            ->assertSee('rel="canonical" href="'.$offerUrl.'"', false);
        $this->get('/fornecedores/'.$visible->supplier->slug)->assertOk()
            ->assertSee('<main id="catalog-initial">', false)
            ->assertSee('>Regata do catálogo</a>', false);
        $this->get('/busca?q=consulta')->assertOk()->assertSee('content="noindex"', false)
            ->assertHeader('X-Robots-Tag', 'noindex')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->get('/sitemap.xml')->assertOk()
            ->assertSee($offerUrl)
            ->assertSee('https://catalogo.example.test/fornecedores/'.$visible->supplier->slug)
            ->assertDontSee($expired->slug)
            ->assertDontSee($expired->supplier->slug)
            ->assertDontSee('/busca');
    }

    public function test_feedback_and_moderation_preserve_offer_publication(): void
    {
        $offer = $this->offer();
        $draft = $this->offer(offer: ['status' => 'draft']);
        $this->postJson('/feedback', ['type' => 'search', 'useful' => false])->assertCreated();
        $this->assertDatabaseHas('feedback', ['type' => 'search', 'useful' => false, 'moderation_status' => null]);

        $report = ['type' => 'offer_report', 'reason_code' => 'price'];
        $this->postJson('/feedback', $report + ['offer_slug' => $draft->slug])->assertNotFound();
        $this->postJson('/feedback', $report + ['offer_slug' => $offer->slug])->assertCreated();

        $id = DB::table('feedback')->where('offer_id', $offer->id)->value('id');
        $this->assertDatabaseHas('feedback', ['id' => $id, 'moderation_status' => 'pending']);
        $this->patchJson('/admin/reports/'.$id, ['status' => 'reviewed'])->assertUnauthorized();
        $admin = User::create(['name' => 'Admin', 'email' => 'moderacao@example.test', 'password' => 'senha-ficticia-de-teste']);
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin)->withoutVite()->get('/admin/reports')->assertOk()->assertSee($offer->title);
        $this->patch('/admin/reports/'.$id, ['status' => 'reviewed'])->assertRedirect('/admin/reports');
        $this->assertDatabaseHas('feedback', ['id' => $id, 'moderation_status' => 'reviewed']);
        $this->assertDatabaseHas('audit_logs', ['entity_id' => $id, 'action' => 'offer_report.moderated']);
        $this->assertDatabaseHas('offers', ['id' => $offer->id, 'status' => 'published']);
    }

    private function offer(array $supplier = [], array $offer = []): Offer
    {
        $supplierModel = Supplier::factory()->create($supplier + [
            'status' => 'active', 'authorization_status' => 'authorized', 'authorized_at' => now()->subDay(),
        ]);
        $model = Offer::factory()->for($supplierModel)->create($offer + [
            'status' => 'published', 'expires_at' => now()->addDay(), 'last_confirmed_at' => now(),
        ]);
        OfferImage::factory()->for($model)->create(['authorized_at' => now()->subHour()]);

        return $model;
    }

    public function test_public_offer_exposes_only_eligible_data_and_safe_contact(): void
    {
        $offer = $this->offer([
            'authorization_reference' => 'documento-privado', 'contact_type' => 'whatsapp', 'official_contact' => '+5511912345678',
        ], ['title' => 'Regata de linho', 'description' => 'Descrição pública']);

        $this->get('/ofertas/'.$offer->slug)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('OfferDetail')->where('offer.title', 'Regata de linho')
            ->where('offer.supplier.contact.url', 'https://wa.me/5511912345678')
            ->missing('offer.supplier.authorization_reference')->missing('offer.supplier.official_contact'));
    }

    public function test_ineligible_offer_and_supplier_are_not_public(): void
    {
        $draft = $this->offer(offer: ['status' => 'draft']);
        $revoked = $this->offer(['authorization_status' => 'revoked']);
        $this->get('/ofertas/'.$draft->slug)->assertNotFound();
        $this->get('/ofertas/'.$revoked->slug)->assertNotFound();
        $this->get('/fornecedores/'.$revoked->supplier->slug)->assertNotFound();
    }

    public function test_directory_and_supplier_profile_only_include_suppliers_with_eligible_offers(): void
    {
        $visible = $this->offer(['name' => 'Luma Atacado'], ['title' => 'Vestido midi']);
        $this->offer(['name' => 'Sem publicação'], ['status' => 'draft']);

        $this->get('/fornecedores?q=Luma')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Suppliers')->has('suppliers', 1)->where('suppliers.0.name', 'Luma Atacado')->where('suppliers.0.offers_count', 1));
        $this->get('/fornecedores/'.$visible->supplier->slug)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('SupplierDetail')->where('supplier.name', 'Luma Atacado')->has('offers', 1));
    }
}
