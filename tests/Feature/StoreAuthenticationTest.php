<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreAuthenticationTest extends TestCase
{
    public function test_a_visitor_can_register_and_starts_a_new_session(): void
    {
        $this->migrateIsolatedTestDatabase();
        $this->get(route('register'))->assertOk();

        $sessionId = session()->getId();
        $password = Str::random(24);
        $email = 'registro@example.test';

        $this->post(route('register.store'), [
            'name' => 'Cliente de prueba',
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
            'email_verified_at' => now(),
            'role' => 'admin',
        ])->assertRedirect(route('home'));

        $user = User::query()->where('email', $email)->sole();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertNull($user->email_verified_at);
        $this->assertNotSame($sessionId, session()->getId());
    }

    public function test_registration_rejects_invalid_and_duplicate_credentials(): void
    {
        $this->migrateIsolatedTestDatabase();
        $existingUser = User::factory()->create();
        $password = Str::random(24);
        $form = [
            'name' => 'Cliente de prueba',
            'email' => $existingUser->email,
            'password' => $password,
            'password_confirmation' => $password,
        ];

        $this->from(route('register'))->post(route('register.store'), [
            'name' => '',
            'email' => 'no-es-un-correo',
            'password' => $password,
            'password_confirmation' => Str::random(24),
        ])->assertRedirect(route('register'))
            ->assertSessionHasErrors(['name', 'email', 'password'])
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');

        $this->from(route('register'))->post(route('register.store'), $form)
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_user_can_sign_in_with_valid_credentials_and_regenerates_the_session(): void
    {
        $this->migrateIsolatedTestDatabase();
        $password = Str::random(24);
        $user = User::factory()->create(['password' => $password]);
        $this->get(route('login'))->assertOk();
        $sessionId = session()->getId();
        $token = session()->token();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => $password])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($sessionId, session()->getId());
        $this->assertNotSame($token, session()->token());
        $this->get(route('login'))->assertRedirect(route('home'));
        $this->get(route('register'))->assertRedirect(route('home'));
        $this->get(route('home'))
            ->assertSeeHtml('<details')
            ->assertSeeInOrder(['<summary', e($user->name), '</summary>', route('logout'), 'Cerrar sesión'], false)
            ->assertSeeHtml('name="_token"')
            ->assertDontSee('Iniciar sesión')
            ->assertDontSee('Crear cuenta');
    }

    public function test_guest_can_browse_the_catalog_and_continue_to_a_protected_route_after_login(): void
    {
        $this->migrateIsolatedTestDatabase();
        $password = Str::random(24);
        $user = User::factory()->create(['password' => $password]);

        Route::match(['GET', 'POST'], '/prueba-p08/pedido', fn () => response()->noContent())
            ->middleware(['web', 'auth']);

        $protectedUrl = url('/prueba-p08/pedido');

        $this->get(route('catalog.index'))->assertOk();
        $this->assertGuest();
        $this->post($protectedUrl)->assertRedirect(route('login'));
        $this->get($protectedUrl)->assertRedirect(route('login'));

        $this->post(route('login.store'), ['email' => $user->email, 'password' => $password])
            ->assertRedirect($protectedUrl);
        $this->assertAuthenticatedAs($user);
        $this->get($protectedUrl)->assertNoContent();
        $this->post($protectedUrl)->assertNoContent();
    }

    public function test_invalid_credentials_leave_the_visitor_signed_out(): void
    {
        $this->migrateIsolatedTestDatabase();
        $user = User::factory()->create(['password' => Str::random(24)]);

        foreach ([$user->email, 'desconocido@example.test'] as $email) {
            $this->from(route('login'))->post(route('login.store'), [
                'email' => $email,
                'password' => Str::random(24),
            ])->assertRedirect(route('login'))
                ->assertSessionHasErrors(['email' => 'El correo electrónico o la contraseña son incorrectos.'])
                ->assertSessionHasInput('email', $email)
                ->assertSessionMissing('_old_input.password');

            $this->assertGuest();
        }
    }

    public function test_passwords_are_checked_without_bcrypt_truncation(): void
    {
        $this->migrateIsolatedTestDatabase();
        $password = Str::random(72);
        $user = User::factory()->create(['password' => $password]);

        $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => $password.Str::random(1),
        ])->assertRedirect(route('login'))->assertSessionHasErrors('password');
        $this->assertGuest();

        $longPassword = str_repeat('é', 37);
        $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Cliente de prueba',
            'email' => 'otro@example.test',
            'password' => $longPassword,
            'password_confirmation' => $longPassword,
        ])->assertRedirect(route('register'))->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 1);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => $password,
        ])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_repeated_login_attempts_are_rate_limited(): void
    {
        $this->migrateIsolatedTestDatabase();
        $credentials = ['email' => 'desconocido@example.test', 'password' => Str::random(24)];

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->from(route('login'))->post(route('login.store'), $credentials)->assertRedirect(route('login'));
        }

        $this->post(route('login.store'), $credentials)->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_logout_invalidates_the_session_and_regenerates_the_csrf_token(): void
    {
        $this->migrateIsolatedTestDatabase();
        $this->actingAs(User::factory()->create());
        $this->withSession(['session-marker' => 'authenticated']);
        $sessionId = session()->getId();
        $token = session()->token();

        $this->post(route('logout'))->assertRedirect(route('home'))->assertSessionMissing('session-marker');

        $this->assertGuest();
        $this->assertNotSame($sessionId, session()->getId());
        $this->assertNotSame($token, session()->token());
        $this->get(route('logout'))->assertMethodNotAllowed();
        $this->post(route('logout'))->assertRedirect(route('login'));
    }

    public function test_authentication_posts_require_csrf_protection(): void
    {
        $this->migrateIsolatedTestDatabase();
        // Laravel bypasses CSRF checks in the testing environment.
        $this->app->instance('env', 'production');

        $this->post(route('register.store'))->assertStatus(419);
        $this->post(route('login.store'))->assertStatus(419);
        $this->actingAs(User::factory()->create());
        $this->post(route('logout'))->assertStatus(419);
        $this->assertAuthenticated();

        $this->get(route('home'))->assertSeeHtml('name="_token"');
        $this->post(route('logout'), ['_token' => session()->token()])->assertRedirect(route('home'));
        $this->assertGuest();
    }
}
