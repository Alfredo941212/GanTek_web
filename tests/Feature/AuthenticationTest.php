<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;
use Mockery;
use Tests\TestCase;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

class AuthenticationTest extends TestCase
{
    public function test_password_login_and_logout_are_preserved(): void
    {
        $user = User::factory()->create(['password' => 'TestPassword123!']);
        $this->get(route('login'))->assertOk();
        $this->post(route('login.process'), ['email' => $user->email, 'password' => 'TestPassword123!', 'plan' => 'gratis'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_password_login_requires_explicit_plan_selection(): void
    {
        $user = User::factory()->create(['password' => 'TestPassword123!']);

        $this->post(route('login.process'), [
            'email' => $user->email,
            'password' => 'TestPassword123!',
        ])->assertSessionHasErrors('plan');

        $this->assertGuest();
    }

    public function test_selecting_premium_at_login_opens_plan_and_payments(): void
    {
        $user = User::factory()->create(['password' => 'TestPassword123!']);

        $this->post(route('login.process'), [
            'email' => $user->email,
            'password' => 'TestPassword123!',
            'plan' => 'premium',
        ])->assertRedirect(route('subscription.show'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_credentials_are_visible_and_login_is_rate_limited(): void
    {
        $email = 'bad@example.test';
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->followingRedirects()->from(route('login'))->post(route('login.process'), ['email' => $email, 'password' => 'incorrect', 'plan' => 'gratis'])->assertOk()->assertSee('Correo o contraseña incorrectos.');
        }
        $this->post(route('login.process'), ['email' => $email, 'password' => 'incorrect', 'plan' => 'gratis'])->assertStatus(429);
    }

    public function test_social_login_does_not_overwrite_existing_password_or_grant_catalog_access(): void
    {
        $user = User::factory()->create(['password' => 'KeepThisPassword!', 'google_id' => 'demo-google-id']);
        $hash = $user->password;
        $socialUser = (new SocialUser)->map(['id' => 'demo-google-id', 'name' => 'Demo', 'email' => $user->email, 'avatar' => null]);
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andReturn($socialUser);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
        $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertSame($hash, $user->fresh()->password);
        $this->assertTrue(Hash::check('KeepThisPassword!', $user->fresh()->password));
        $this->assertFalse($user->fresh()->puede_gestionar_catalogos);
    }

    public function test_user_can_register_with_secure_password(): void
    {
        $response = $this->post(route('register.process'), [
            'name' => 'Usuario GanTek',
            'email' => 'nuevo@gantek.test',
            'privacy_accepted' => '1',
            'terms_accepted' => '1',
            'password' => 'GanTek123',
            'password_confirmation' => 'GanTek123',
        ]);

        $response->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();

        $user = User::where('email', 'nuevo@gantek.test')->first();

        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('GanTek123', $user->password));
        $this->assertFalse($user->puede_gestionar_catalogos);
    }

    public function test_registration_requires_acceptance_of_privacy_notice(): void
    {
        $this->from(route('register'))->post(route('register.process'), [
            'name' => 'Usuario GanTek',
            'email' => 'sin-aviso@gantek.test',
            'password' => 'GanTek123',
            'password_confirmation' => 'GanTek123',
        ])->assertRedirect(route('register'))->assertSessionHasErrors('privacy_accepted');

        $this->assertDatabaseMissing('users', ['email' => 'sin-aviso@gantek.test']);
    }

    public function test_public_information_pages_are_available(): void
    {
        foreach (['inicio', 'privacidad', 'terminos', 'permisos'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_registration_requires_terms_acceptance(): void
    {
        $this->from(route('register'))->post(route('register.process'), [
            'name' => 'Usuario GanTek',
            'email' => 'sin-terminos@gantek.test',
            'privacy_accepted' => '1',
            'password' => 'GanTek123',
            'password_confirmation' => 'GanTek123',
        ])->assertRedirect(route('register'))->assertSessionHasErrors('terms_accepted');

        $this->assertDatabaseMissing('users', ['email' => 'sin-terminos@gantek.test']);
    }

    public function test_new_google_user_must_accept_documents_before_account_creation(): void
    {
        $socialUser = (new SocialUser)->map(['id' => 'nuevo-google-id', 'name' => 'Nuevo Usuario', 'email' => 'google-nuevo@gantek.test', 'avatar' => null]);
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andReturn($socialUser);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $this->get(route('auth.google.callback'))->assertRedirect(route('auth.google.confirm'));
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'google-nuevo@gantek.test']);
        $this->from(route('auth.google.confirm'))->post(route('auth.google.confirm.process'), [
            'privacy_accepted' => '1',
        ])->assertSessionHasErrors('terms_accepted');
        $this->assertDatabaseMissing('users', ['email' => 'google-nuevo@gantek.test']);

        $this->post(route('auth.google.confirm.process'), [
            'privacy_accepted' => '1',
            'terms_accepted' => '1',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'google-nuevo@gantek.test', 'google_id' => 'nuevo-google-id']);
    }

    public function test_google_confirmation_without_verified_callback_cannot_create_account(): void
    {
        $this->post(route('auth.google.confirm.process'), [
            'privacy_accepted' => '1',
            'terms_accepted' => '1',
        ])->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_registration_rejects_duplicate_email_and_weak_password(): void
    {
        User::factory()->create([
            'email' => 'existente@gantek.test',
        ]);

        $response = $this->from(route('register'))->post(
            route('register.process'),
            [
                'name' => 'Usuario Prueba',
                'email' => 'existente@gantek.test',
                'password' => '12345678',
                'password_confirmation' => '12345678',
            ]
        );

        $response->assertRedirect(route('register'));

        $response->assertSessionHasErrors([
            'email',
            'password',
        ]);
    }

    public function test_password_reset_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'recuperacion@gantek.test',
        ]);

        $response = $this->post(route('password.email'), [
            'email' => $user->email,
        ]);

        $response->assertSessionHas('status');

        Notification::assertSentTo(
            $user,
            ResetPassword::class
        );
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'reset@gantek.test',
            'password' => 'Anterior123',
        ]);

        $token = Password::createToken($user);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NuevaGanTek123',
            'password_confirmation' => 'NuevaGanTek123',
        ]);

        $response->assertRedirect(route('login'));

        $this->assertTrue(
            Hash::check(
                'NuevaGanTek123',
                $user->fresh()->password
            )
        );
    }
}
