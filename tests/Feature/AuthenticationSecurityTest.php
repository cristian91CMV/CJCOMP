<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\PasswordResetLinkNotification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthenticationSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_reset_request_does_not_disclose_whether_an_email_exists(): void
    {
        Notification::fake();
        $user = $this->user('reset-known@example.test');
        $genericMessage = 'Si existe una cuenta con ese correo, recibirá instrucciones para restablecer su contraseña.';

        $knownResponse = $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email]);
        $unknownResponse = $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'missing@example.test']);

        $knownResponse->assertRedirect(route('password.request'))
            ->assertSessionHas('status', $genericMessage);
        $unknownResponse->assertRedirect(route('password.request'))
            ->assertSessionHas('status', $genericMessage);
        Notification::assertSentTo($user, PasswordResetLinkNotification::class);

        $knownToken = null;
        Notification::assertSentTo($user, PasswordResetLinkNotification::class, function ($notification) use (&$knownToken): bool {
            $knownToken = $notification->token;

            return true;
        });

        $this->assertIsString($knownToken);
        $this->assertNotSame('', $knownToken);

        $throttledResponse = $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email]);
        $throttledResponse->assertSessionHas('status', $genericMessage);
        Notification::assertSentToTimes($user, PasswordResetLinkNotification::class, 1);
    }

    public function test_valid_password_reset_is_one_time_and_does_not_reuse_the_old_password(): void
    {
        $user = $this->user('reset-once@example.test');
        $token = Password::broker()->createToken($user);
        $payload = [
            'email' => $user->email,
            'token' => $token,
            'password' => 'NuevaClaveSegura123!',
            'password_confirmation' => 'NuevaClaveSegura123!',
        ];

        $this->post(route('password.update'), $payload)
            ->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NuevaClaveSegura123!', $user->fresh()->password));
        $this->assertFalse(Hash::check('ClaveAnterior123!', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

        $this->from(route('password.request'))
            ->post(route('password.update'), $payload)
            ->assertSessionHasErrors('email');
    }

    public function test_expired_password_reset_token_is_rejected(): void
    {
        $user = $this->user('reset-expired@example.test');
        $token = Password::broker()->createToken($user);
        DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->update(['created_at' => now()->subMinutes(config('auth.passwords.users.expire') + 1)]);

        $this->from(route('password.request'))
            ->post(route('password.update'), [
                'email' => $user->email,
                'token' => $token,
                'password' => 'NuevaClaveSegura123!',
                'password_confirmation' => 'NuevaClaveSegura123!',
            ])
            ->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('ClaveAnterior123!', $user->fresh()->password));
    }

    public function test_profile_password_change_requires_the_current_password_and_invalidates_the_session(): void
    {
        Role::firstOrCreate(['name' => 'cliente', 'guard_name' => 'web']);
        Notification::fake();
        $user = $this->user('profile-security@example.test');
        $user->assignRole('cliente');
        $this->actingAs($user)->get(route('cliente.inicio'))->assertOk();
        $sessionPasswordHashKey = 'password_hash_web_'.$user->id;
        $previousSessionPasswordHash = app('session.store')->get($sessionPasswordHashKey);

        $payload = [
            'usuario' => 'profile-security',
            'name' => 'Perfil Seguro',
            'email' => 'profile-security-new@example.test',
            'new_password' => 'NuevaClaveSegura123!',
            'new_password_confirmation' => 'NuevaClaveSegura123!',
        ];

        $this->actingAs($user)
            ->put(route('profile.update'), $payload)
            ->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('ClaveAnterior123!', $user->fresh()->password));

        $this->actingAs($user)
            ->put(route('profile.update'), [...$payload, 'current_password' => 'ClaveAnterior123!'])
            ->assertOk()
            ->assertJson(['success' => true]);

        $user->refresh();
        $this->assertTrue(Hash::check('NuevaClaveSegura123!', $user->password));
        $this->assertNotSame($previousSessionPasswordHash, app('session.store')->get($sessionPasswordHashKey));
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->get(route('cliente.inicio'))->assertOk();
    }

    public function test_password_fields_render_independent_accessible_visibility_buttons(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-password-toggle', false)
            ->assertSee('aria-label="Mostrar contraseña"', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('data-password-toggle', false);

        $response = $this->get(route('password.reset', [
            'token' => 'sample-reset-token',
            'email' => 'reset-view@example.test',
        ]));
        $response->assertOk()
            ->assertSee('data-password-toggle', false);
        $this->assertSame('no-referrer', $response->headers->get('Referrer-Policy'));
    }

    public function test_login_returns_customer_to_the_requested_product_action(): void
    {
        Role::firstOrCreate(['name' => 'cliente', 'guard_name' => 'web']);
        $user = $this->user('intended-login@example.test');
        $user->assignRole('cliente');
        $destination = '/productos/42?intent=buy';

        $this->get(route('login', ['redirect' => $destination]))->assertOk();
        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'ClaveAnterior123!',
        ])->assertRedirect($destination);
    }

    public function test_registration_returns_customer_to_the_requested_destination(): void
    {
        Role::firstOrCreate(['name' => 'cliente', 'guard_name' => 'web']);
        $destination = '/servicios/agendar';

        $this->get(route('login', ['redirect' => $destination]))->assertOk();
        $this->get(route('register'))->assertOk();
        $this->post(route('register'), [
            'usuario' => 'cliente-intencion',
            'name' => 'Cliente Intención',
            'apellido_paterno' => 'Prueba',
            'email' => 'intended-register@example.test',
            'password' => 'ClaveNueva123!',
            'password_confirmation' => 'ClaveNueva123!',
        ])->assertRedirect($destination);
    }

    public function test_login_returns_to_a_protected_page_requested_before_authentication(): void
    {
        Role::firstOrCreate(['name' => 'cliente', 'guard_name' => 'web']);
        $user = $this->user('intended-protected@example.test');
        $user->assignRole('cliente');

        $this->get(route('cliente.compras.index'))->assertRedirect(route('login'));
        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'ClaveAnterior123!',
        ])->assertRedirect(route('cliente.compras.index'));
    }

    public function test_login_ignores_external_redirect_destinations(): void
    {
        Role::firstOrCreate(['name' => 'cliente', 'guard_name' => 'web']);
        $user = $this->user('intended-external@example.test');
        $user->assignRole('cliente');

        $this->get(route('login', ['redirect' => 'https://malicious.example/']))->assertOk();
        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'ClaveAnterior123!',
        ])->assertRedirect(route('cliente.inicio'));
    }

    public function test_verification_and_password_reset_emails_embed_the_cjcomp_logo(): void
    {
        $user = $this->user('branded-email@example.test');

        $verificationMail = (new VerifyEmail())->toMail($user);
        $verificationHtml = app('mailer')->render(
            $verificationMail->view,
            $verificationMail->viewData
        );

        $this->assertSame('Verifica tu correo | CJCOMP', $verificationMail->subject);
        $this->assertStringContainsString('data:image/png;base64,', $verificationHtml);
        $this->assertStringContainsString('Verificar mi correo', $verificationHtml);

        $resetMail = (new PasswordResetLinkNotification('sample-reset-token'))->toMail($user);
        $resetHtml = app('mailer')->render($resetMail->view, $resetMail->viewData);

        $this->assertStringContainsString('data:image/png;base64,', $resetHtml);
        $this->assertStringContainsString('Restablecer contraseña', $resetHtml);
    }

    public function test_new_customer_can_verify_email_without_being_blocked_before_verification(): void
    {
        Role::firstOrCreate(['name' => 'cliente', 'guard_name' => 'web']);
        Notification::fake();

        $this->post(route('register'), [
            'name' => 'Cliente Nuevo',
            'usuario' => 'cliente-nuevo',
            'apellido_paterno' => 'Prueba',
            'email' => 'cliente-nuevo@example.test',
            'password' => 'ClaveNueva123!',
            'password_confirmation' => 'ClaveNueva123!',
        ])->assertRedirect(route('cliente.inicio'));

        $user = User::where('email', 'cliente-nuevo@example.test')->firstOrFail();
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->assertFalse($user->hasVerifiedEmail());
        $this->get(route('cliente.inicio'))->assertOk();
        $this->get(route('verification.notice'))
            ->assertOk()
            ->assertSee(route('verification.send'), false);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())]
        );

        $this->get($verificationUrl)->assertRedirect('/');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_verification_link_shows_guidance_when_another_account_is_signed_in(): void
    {
        $linkOwner = $this->user('link-owner@example.test');
        $signedInUser = $this->user('other-account@example.test');

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $linkOwner->id, 'hash' => sha1($linkOwner->getEmailForVerification())]
        );

        $this->actingAs($signedInUser)
            ->get($verificationUrl)
            ->assertForbidden()
            ->assertSee('El enlace corresponde a otra cuenta');
    }

    private function user(string $email): User
    {
        return User::create([
            'name' => 'Usuario de prueba',
            'username' => null,
            'email' => $email,
            'password' => Hash::make('ClaveAnterior123!'),
        ]);
    }
}
