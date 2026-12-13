<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_investor_resets_a_forgotten_password_with_a_single_use_link(): void
    {
        Notification::fake();
        config(['app.url' => 'https://rem.test']);
        $user = User::create(['name' => 'Ana', 'email' => 'ana@example.test', 'password' => 'old-password']);

        $this->get('/portal/login')->assertSee('/portal/forgot-password');
        $this->get('/portal/forgot-password')->assertOk();
        $this->post('/portal/forgot-password', ['email' => 'nobody@example.test'])->assertSessionHas('sent');
        Notification::assertNothingSent();
        $this->post('http://evil.test/portal/forgot-password', ['email' => $user->email])->assertSessionHas('sent');

        $token = '';
        Notification::assertSentTo($user, ResetPassword::class, function ($n) use ($user, &$token) {
            $token = $n->token;

            return str_starts_with($n->toMail($user)->actionUrl, 'https://rem.test/portal/reset-password/');
        });

        $this->get("/portal/reset-password/{$token}?email={$user->email}")->assertOk();
        $data = ['token' => $token, 'email' => $user->email, 'password' => 'new-password', 'password_confirmation' => 'new-password'];
        $this->post('/portal/reset-password', $data)->assertRedirect('/portal/login');
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->post('/portal/reset-password', $data)->assertSessionHasErrors('email'); // used up
    }
}
