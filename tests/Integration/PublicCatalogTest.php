<?php

namespace Tests\Integration;

use App\Modules\Catalog\Models\Offer;
use App\Modules\Catalog\Models\OfferImage;
use App\Modules\Supplier\Models\Supplier;
use Inertia\Testing\AssertableInertia;

class PublicCatalogTest extends PostgresTestCase
{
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
