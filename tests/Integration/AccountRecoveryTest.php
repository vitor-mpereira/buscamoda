<?php

namespace Tests\Integration;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

class AccountRecoveryTest extends PostgresTestCase
{
    public function test_password_reset_link_is_single_use_and_updates_the_password(): void
    {
        Notification::fake();
        $user = User::create(['name' => 'Lojista', 'email' => 'reset@example.test', 'password' => 'senha-antiga-de-teste']);
        $this->post('/recuperar-senha', ['email' => $user->email])->assertRedirect();
        $notification = Notification::sent($user, ResetPassword::class)->sole();
        $data = ['email' => $user->email, 'token' => $notification->token, 'password' => 'nova-senha-longa-de-teste', 'password_confirmation' => 'nova-senha-longa-de-teste'];
        $this->post('/redefinir-senha', $data)->assertRedirectToRoute('member.login');
        $this->assertTrue(Hash::check($data['password'], $user->fresh()->password));
        $this->post('/redefinir-senha', $data)->assertSessionHasErrors('email');
    }

    public function test_email_confirmation_requires_a_signed_link_for_the_logged_in_user(): void
    {
        Notification::fake();
        $user = User::create(['name' => 'Lojista', 'email' => 'verify@example.test', 'password' => 'senha-longa-de-teste']);
        $this->actingAs($user)->post('/confirmar-email')->assertRedirect();
        Notification::assertSentTo($user, VerifyEmail::class);
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->get('/confirmar-email/'.$user->id.'/'.sha1($user->email))->assertForbidden();
        $this->get($url)->assertRedirectToRoute('member.account');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }
}
