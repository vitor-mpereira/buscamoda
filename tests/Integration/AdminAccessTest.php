<?php

namespace Tests\Integration;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminAccessTest extends PostgresTestCase
{
    public function test_guests_and_members_cannot_access_the_admin_area(): void
    {
        $this->get('/admin/suppliers')->assertRedirectToRoute('admin.login');
        $this->get('/api/v1/admin/suppliers')->assertUnauthorized();

        $member = User::create(['name' => 'Membro', 'email' => 'membro@example.test', 'password' => 'senha-ficticia-de-teste']);

        $this->actingAs($member)->get('/admin/suppliers')->assertForbidden();
        $this->postJson('/api/v1/admin/suppliers', ['name' => 'Fornecedor'])->assertForbidden();
        $this->assertDatabaseCount('suppliers', 0);
    }

    public function test_only_an_admin_can_sign_in_and_can_sign_out(): void
    {
        $password = 'senha-ficticia-de-teste';
        $member = User::create(['name' => 'Membro', 'email' => 'membro@example.test', 'password' => $password]);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => $password]);
        $admin->forceFill(['role' => 'admin'])->save();
        $this->withoutVite();

        $this->get('/admin/login')->assertOk()->assertSee('Entrar na administração');
        $this->from('/admin/login')->post('/admin/login', ['email' => $member->email, 'password' => $password])
            ->assertRedirect('/admin/login')->assertSessionHasErrors(['email' => 'E-mail ou senha inválidos.']);
        $this->assertGuest();

        $this->post('/admin/login', ['email' => 'ADMIN@EXAMPLE.TEST', 'password' => $password])
            ->assertRedirectToRoute('admin.suppliers.index');
        $this->assertAuthenticatedAs($admin);
        $response = $this->get('/admin/suppliers')->assertOk()->assertSee('Novo fornecedor');
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));

        $this->post('/admin/logout')->assertRedirectToRoute('admin.login');
        $this->assertGuest();
    }

    public function test_repeated_attempts_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->postJson('/admin/login', ['email' => 'inexistente@example.test', 'password' => 'incorreta'])
                ->assertUnprocessable();
        }

        $this->postJson('/admin/login', ['email' => 'INEXISTENTE@example.test', 'password' => 'incorreta'])
            ->assertTooManyRequests();
    }

    public function test_console_provisions_an_admin_with_a_hashed_password(): void
    {
        $password = 'senha-ficticia-de-teste';
        $this->artisan('admin:create')
            ->expectsQuestion('Nome', 'Operadora de teste')
            ->expectsQuestion('E-mail', 'OPERADORA@example.test')
            ->expectsQuestion('Senha (mínimo de 16 caracteres)', $password)
            ->expectsQuestion('Confirme a senha', $password)
            ->assertSuccessful();

        $user = User::where('email', 'operadora@example.test')->sole();
        $this->assertTrue($user->isAdministrator());
        $this->assertNotSame($password, $user->password);
        $this->assertTrue(Hash::check($password, $user->password));
    }
}
