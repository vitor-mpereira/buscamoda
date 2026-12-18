<?php

namespace Tests\Integration;

use App\Models\User;
use App\Modules\Identity\Actions\CatalogAccess;
use App\Modules\Identity\Actions\ManageCatalogAccess;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CatalogAccessTest extends PostgresTestCase
{
    public function test_plan_periods_are_calculated_on_the_server(): void
    {
        $this->signInSubscriber();
        $member = User::where('email', 'fixture-member@example.test')->sole();
        $admin = User::where('email', 'fixture-admin@example.test')->sole();
        $this->actingAs($admin);
        foreach (['30-days' => '2028-03-30', '90-days' => '2028-05-29', 'annual' => '2029-02-28'] as $plan => $expected) {
            $this->post('/admin/access/'.$member->id, [
                'plan' => $plan, 'starts_at' => '2028-02-29', 'ends_at' => '2099-01-01', 'reason' => 'Pagamento de teste',
            ])->assertRedirect();
            $end = DB::table('catalog_access_grants')->orderByDesc('id')->value('ends_at');
            $this->assertSame($expected, CarbonImmutable::parse($end)->toDateString());
        }
        $this->postJson('/admin/access/'.$member->id, ['plan' => 'inexistente', 'starts_at' => '2028-02-29', 'reason' => 'Teste'])
            ->assertUnprocessable();
    }

    public function test_admin_can_grant_access_and_revocation_blocks_the_same_session(): void
    {
        $this->withoutVite();
        $this->freezeTime();
        $admin = User::create(['name' => 'Admin', 'email' => 'flow-admin@example.test', 'password' => 'senha-ficticia-de-teste']);
        $admin->forceFill(['role' => 'admin'])->save();
        $member = User::create(['name' => 'Lojista', 'email' => 'flow-member@example.test', 'password' => 'senha-ficticia-de-teste']);
        $member->markEmailAsVerified();
        $data = ['starts_at' => now()->toDateString(), 'ends_at' => now()->addDays(30)->toDateString(), 'reason' => 'Pagamento confirmado no ensaio'];
        $this->actingAs($member)->post('/admin/access/'.$member->id, $data)->assertForbidden();
        $this->actingAs($admin)->get('/admin/access?email='.$member->email)->assertOk()->assertSee($member->email);
        $this->post('/admin/access/'.$member->id, $data)->assertRedirect();
        $grant = DB::table('catalog_access_grants')->where('user_id', $member->id)->sole();
        $response = $this->actingAs($member)->get('/busca')->assertOk();
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->getJson('/api/v1/search')->assertOk();
        $this->post('/sair')->assertRedirectToRoute('member.login');
        $this->post('/entrar', ['email' => $member->email, 'password' => 'senha-ficticia-de-teste'])
            ->assertRedirectToRoute('search.results');
        $this->actingAs($admin)->delete('/admin/access/'.$grant->id)->assertRedirect();
        $this->actingAs($member)->get('/busca')->assertRedirectToRoute('member.account');
        $this->getJson('/api/v1/search')->assertForbidden();
    }

    public function test_catalog_routes_deny_guests_and_members_without_access(): void
    {
        $apiPaths = ['/api/v1/search', '/api/v1/search/00000000-0000-4000-8000-000000000001', '/api/v1/catalog/offers/test/images/1'];
        foreach (['/busca', '/fornecedores', '/ofertas/test'] as $path) {
            $this->get($path)->assertRedirectToRoute('member.login');
        }
        foreach ($apiPaths as $path) {
            $this->getJson($path)->assertUnauthorized();
        }
        $member = User::create(['name' => 'Lojista', 'email' => 'blocked@example.test', 'password' => 'senha-ficticia-de-teste']);
        $this->actingAs($member);
        $this->get('/busca')->assertRedirectToRoute('member.account');
        foreach ($apiPaths as $path) {
            $this->getJson($path)->assertForbidden();
        }
    }

    public function test_registration_never_accepts_an_admin_role_or_access_from_the_client(): void
    {
        $this->withoutVite();
        $this->post('/cadastro', [
            'name' => 'Lojista', 'email' => 'REGISTER@example.test',
            'password' => 'senha-ficticia-de-teste', 'password_confirmation' => 'senha-ficticia-de-teste',
            'role' => 'admin', 'ends_at' => now()->addYear()->toDateString(),
        ])->assertRedirectToRoute('member.account');
        $member = User::where('email', 'register@example.test')->sole();
        $this->assertAuthenticatedAs($member);
        $this->assertFalse($member->isAdministrator());
        $this->assertFalse(app(CatalogAccess::class)->allows($member));
        $this->get('/conta')->assertOk()->assertSee('Confirme seu e-mail');
        $this->post('/sair')->assertRedirectToRoute('member.login');
        $this->assertGuest();
    }

    public function test_manual_grants_are_audited_and_revocation_is_idempotent(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'grant-admin@example.test', 'password' => 'senha-ficticia-de-teste']);
        $admin->forceFill(['role' => 'admin'])->save();
        $member = User::create(['name' => 'Lojista', 'email' => 'grant-member@example.test', 'password' => 'senha-ficticia-de-teste']);
        $member->markEmailAsVerified();
        $manager = app(ManageCatalogAccess::class);
        $id = $manager->grant($admin, $member, now()->subMinute(), now()->addMonth(), 'Confirmação manual de teste');
        $member->forceFill(['email_verified_at' => null])->save();
        $this->assertFalse(app(CatalogAccess::class)->allows($member));
        $member->markEmailAsVerified();
        $this->assertTrue(app(CatalogAccess::class)->allows($member));
        $this->assertDatabaseHas('audit_logs', ['action' => 'catalog_access.granted', 'entity_id' => $id]);
        $manager->revoke($admin, $id);
        $manager->revoke($admin, $id);
        $this->assertFalse(app(CatalogAccess::class)->allows($member));
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'catalog_access.revoked')->where('entity_id', $id)->count());

        $this->expectException(HttpException::class);
        $manager->grant($member, $member, now(), now()->addMonth(), 'Tentativa sem permissão');
    }

    public function test_access_respects_start_end_and_revocation_without_changing_roles(): void
    {
        $this->freezeTime();
        $admin = User::create(['name' => 'Admin', 'email' => 'access-admin@example.test', 'password' => 'senha-ficticia-de-teste']);
        $admin->forceFill(['role' => 'admin'])->save();
        $member = User::create(['name' => 'Lojista', 'email' => 'access-member@example.test', 'password' => 'senha-ficticia-de-teste']);
        $member->markEmailAsVerified();
        $access = app(CatalogAccess::class);
        $this->assertFalse($access->allows(null));
        $this->assertTrue($access->allows($admin));
        $this->assertFalse($access->allows($member));

        $start = now()->addDay();
        $end = now()->addDays(31);
        $id = DB::table('catalog_access_grants')->insertGetId([
            'user_id' => $member->id, 'granted_by' => $admin->id,
            'starts_at' => $start, 'ends_at' => $end, 'reason' => 'Ensaio local',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->assertFalse($access->allows($member, $start->copy()->subSecond()));
        $this->assertTrue($access->allows($member, $start));
        $this->assertTrue($access->allows($member, $end->copy()->subSecond()));
        $this->assertFalse($access->allows($member, $end));
        $this->travelTo($start);
        $this->assertTrue(Gate::forUser($member)->allows('access-catalog'));
        $this->assertFalse(Gate::forUser($member)->allows('access-admin'));

        DB::table('catalog_access_grants')->where('id', $id)->update(['revoked_at' => now(), 'revoked_by' => $admin->id]);
        $this->assertFalse($access->allows($member));
    }
}
