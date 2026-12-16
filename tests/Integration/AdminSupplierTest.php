<?php

namespace Tests\Integration;

use App\Models\User;
use App\Modules\Catalog\Models\Offer;
use App\Modules\Supplier\Models\Supplier;
use Illuminate\Support\Facades\DB;

class AdminSupplierTest extends PostgresTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'senha-ficticia-de-teste']);
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin)->withoutVite();
    }

    public function test_admin_manages_supplier_and_archive_preserves_its_offers(): void
    {
        $response = $this->postJson('/api/v1/admin/suppliers', [
            'name' => 'Confecção de teste',
            'slug' => 'confeccao-de-teste',
            'city' => 'São Paulo',
            'state' => 'SP',
            'contact_type' => 'email',
            'official_contact' => 'pedidos@example.test',
            'authorization_status' => 'authorized',
            'authorization_reference' => 'tentativa fora do fluxo',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.authorization_status', 'pending')
            ->assertJsonMissingPath('data.authorization_reference');

        $id = $response->json('data.id');
        $this->patchJson("/api/v1/admin/suppliers/{$id}", ['city' => 'Goiânia', 'state' => 'GO', 'status' => 'active'])
            ->assertOk()->assertJsonPath('data.city', 'Goiânia')->assertJsonPath('data.official_contact', 'pedidos@example.test');
        $this->get('/admin/suppliers?q=Confec')->assertOk()->assertSee('Confecção de teste');
        $this->get("/admin/suppliers/{$id}")->assertOk()->assertSee('Salvar fornecedor');
        $offer = Offer::factory()->create(['supplier_id' => $id]);

        $this->deleteJson("/api/v1/admin/suppliers/{$id}")->assertNoContent();
        $this->assertDatabaseHas('suppliers', ['id' => $id, 'status' => 'archived']);
        $this->assertModelExists($offer);
        $this->patchJson("/api/v1/admin/suppliers/{$id}", ['status' => 'active'])->assertForbidden();
        $this->get("/admin/suppliers/{$id}")->assertOk()->assertSee('Fornecedor arquivado');
    }

    public function test_admin_records_and_revokes_authorization_with_redacted_audit(): void
    {
        $supplier = Supplier::factory()->create();
        $url = "/api/v1/admin/suppliers/{$supplier->id}/authorization";
        $expiry = now()->addDays(10)->toDateString();

        $this->patchJson($url, ['authorization_status' => 'revoked'])
            ->assertUnprocessable()->assertJsonValidationErrors('authorization_status');
        $this->patchJson($url, ['authorization_status' => 'authorized'])
            ->assertUnprocessable()->assertJsonValidationErrors('authorization_reference');
        $this->patchJson($url, [
            'authorization_status' => 'authorized',
            'authorization_reference' => 'documento-privado-123',
            'authorization_expires_at' => $expiry,
        ])->assertOk()
            ->assertJsonPath('data.authorization_status', 'authorized')
            ->assertJsonMissingPath('data.authorization_reference');

        $supplier->refresh();
        $this->assertSame('documento-privado-123', $supplier->authorization_reference);
        $this->assertSame($expiry, $supplier->authorization_expires_at->toDateString());
        $this->assertNotNull($supplier->authorized_at);
        $this->get("/admin/suppliers/{$supplier->id}")->assertOk()->assertSee('documento-privado-123');

        $this->patchJson($url, ['authorization_status' => 'revoked'])
            ->assertOk()->assertJsonPath('data.authorization_status', 'revoked');
        $this->assertSame('documento-privado-123', $supplier->fresh()->authorization_reference);

        $audit = DB::table('audit_logs')->where('entity_id', $supplier->id)->orderBy('id')->get();
        $this->assertCount(2, $audit);
        $this->assertSame('supplier.authorization_changed', $audit[1]->action);
        $this->assertEquals(
            ['from' => 'authorized', 'to' => 'revoked', 'paused_offers' => 0, 'invalidated_images' => 0],
            json_decode($audit[1]->redacted_changes, true),
        );
        $this->assertStringNotContainsString('documento-privado-123', $audit->toJson());
    }

    public function test_invalid_contact_and_slug_are_rejected_and_contacts_can_be_removed(): void
    {
        $supplier = Supplier::factory()->create(['official_contact' => 'pedidos@example.test', 'contact_type' => 'email']);
        $url = "/api/v1/admin/suppliers/{$supplier->id}";

        $this->patchJson($url, ['slug' => 'Não é slug', 'contact_type' => 'whatsapp', 'official_contact' => '123'])
            ->assertUnprocessable()->assertJsonValidationErrors(['slug', 'official_contact']);
        $this->patchJson($url, ['official_contact' => null])
            ->assertUnprocessable()->assertJsonValidationErrors('official_contact');
        $this->patchJson($url, ['contact_type' => null, 'official_contact' => null])
            ->assertOk()->assertJsonPath('data.official_contact', null);
        $this->patchJson($url, ['contact_type' => 'whatsapp', 'official_contact' => '+5511912345678'])
            ->assertOk()->assertJsonPath('data.official_contact', '+5511912345678');
    }

    public function test_admin_sees_expired_authorization_and_cannot_register_a_past_expiry(): void
    {
        $supplier = Supplier::factory()->create([
            'authorization_status' => 'authorized',
            'authorization_expires_at' => now()->subDay(),
        ]);

        $this->get("/admin/suppliers/{$supplier->id}")->assertOk()->assertSee('Vencido');
        $this->getJson("/api/v1/admin/suppliers/{$supplier->id}")
            ->assertOk()->assertJsonPath('data.authorization_expired', true);
        $this->patchJson("/api/v1/admin/suppliers/{$supplier->id}/authorization", [
            'authorization_status' => 'authorized',
            'authorization_reference' => 'protocolo-de-teste',
            'authorization_expires_at' => now()->subDay()->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('authorization_expires_at');
    }
}
