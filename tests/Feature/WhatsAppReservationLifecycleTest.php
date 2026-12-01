<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Models\Reserva;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WhatsAppReservationLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $name, string $email, string $role): User
    {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => bcrypt('password'),
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function productWithStock(int $quantity = 1): Producto
    {
        $product = Producto::create([
            'nombre' => 'Producto WhatsApp',
            'marca' => 'CJCOMP',
            'precio' => 100,
        ]);

        $serials = collect(range(1, $quantity))
            ->map(fn (int $number): string => "WA-SERIE-{$number}")
            ->all();
        app(InventoryService::class)->registerEntry($product->id, $quantity, 60, $serials);

        return $product->fresh();
    }

    public function test_whatsapp_click_creates_a_contact_request_without_reserving_stock(): void
    {
        $client = $this->user('Cliente', 'whatsapp-request@example.test', 'cliente');
        $admin = $this->user('Administrador', 'whatsapp-request-admin@example.test', 'admin');
        $product = $this->productWithStock();
        config(['company.whatsapp' => '+591 (777) 21275']);

        $response = $this->actingAs($client)
            ->postJson(route('productos.reservar', $product))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('confirmed', false)
            ->assertJsonPath('manage_url', route('cliente.reservas.index'));

        $reservation = Reserva::firstOrFail();
        $this->assertStringStartsWith('https://wa.me/59177721275?', $response->json('redirect_url'));
        $firstExpiry = $reservation->expires_at->toDateTimeString();
        $this->postJson(route('productos.reservar', $product))
            ->assertOk()
            ->assertJsonPath('reservation_id', $reservation->id);
        $this->assertSame(1, Reserva::count());
        $this->assertSame($firstExpiry, $reservation->fresh()->expires_at->toDateTimeString());
        $query = [];
        parse_str((string) parse_url($response->json('redirect_url'), PHP_URL_QUERY), $query);

        $this->assertStringContainsString("#{$reservation->id}", $query['text']);
        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $admin->id,
        ]);
        $this->assertNull($reservation->whatsapp_confirmed_at);
        $this->assertSame(0, $product->fresh()->stock_reservado);
        $this->assertSame(1, $product->fresh()->stock_disponible);
        $this->assertEqualsWithDelta(60, now()->diffInMinutes($reservation->expires_at), 0.02);

        $this->get(route('cliente.reservas.index'))
            ->assertOk()
            ->assertSee('Falta enviar el mensaje.')
            ->assertSee('Esta solicitud vence')
            ->assertSee('data-swal-confirm=', false)
            ->assertSee('assets/js/reservas-whatsapp.js', false)
            ->assertDontSee('onsubmit="return confirm(', false);
    }

    public function test_browser_reservation_form_opens_the_whatsapp_chat_with_a_server_redirect(): void
    {
        $client = $this->user('Cliente', 'whatsapp-browser@example.test', 'cliente');
        $product = $this->productWithStock();
        config(['company.whatsapp' => '+591 777 21275']);

        $this->actingAs($client)
            ->get(route('public.productos.show', $product))
            ->assertOk()
            ->assertSee('method="POST" target="_blank"', false)
            ->assertSee(route('productos.reservar', $product), false);

        $response = $this->actingAs($client)->post(route('productos.reservar', $product));
        $response->assertRedirect();
        $this->assertStringStartsWith(
            'https://wa.me/59177721275?text=',
            (string) $response->headers->get('Location')
        );
        $this->assertSame(1, Reserva::count());
        $this->assertSame(0, $product->fresh()->stock_reservado);
    }

    public function test_admin_confirmation_holds_stock_for_24_hours_and_is_idempotent(): void
    {
        $client = $this->user('Cliente', 'whatsapp-confirm@example.test', 'cliente');
        $admin = $this->user('Administrador', 'whatsapp-admin@example.test', 'admin');
        $product = $this->productWithStock();

        $this->actingAs($client)
            ->postJson(route('productos.reservar', $product))
            ->assertOk();
        $reservation = Reserva::firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.reservas.whatsapp.index'))
            ->assertOk()
            ->assertSee('wa-reservation-code', false)
            ->assertSee('Producto WhatsApp')
            ->assertSee('Confirmar por 24 h')
            ->assertSee('data-swal-title="¿Confirmar solicitud #'.$reservation->id.'?"', false)
            ->assertSee('data-swal-title="¿Cerrar solicitud #'.$reservation->id.'?"', false)
            ->assertSee('assets/js/reservas-whatsapp.js', false)
            ->assertDontSee('onsubmit="return confirm(', false);

        $this->patch(route('admin.reservas.whatsapp.confirm', $reservation))
            ->assertRedirect()
            ->assertSessionHas('success');

        $confirmed = $reservation->fresh();
        $this->assertNotNull($confirmed->whatsapp_confirmed_at);
        $this->assertSame($admin->id, $confirmed->whatsapp_confirmed_by);
        $this->assertSame(1, $product->fresh()->stock_reservado);
        $this->assertSame(0, $product->fresh()->stock_disponible);
        $this->assertEquals(86400, $confirmed->whatsapp_confirmed_at->diffInSeconds($confirmed->expires_at));
        $this->get(route('admin.reservas.whatsapp.index'))
            ->assertOk()
            ->assertSee('Liberar stock')
            ->assertSee('data-swal-title="¿Cancelar apartado #'.$reservation->id.'?"', false);

        $expiresAt = $confirmed->expires_at->toDateTimeString();
        $this->patch(route('admin.reservas.whatsapp.confirm', $reservation))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame($expiresAt, $reservation->fresh()->expires_at->toDateTimeString());
        $this->assertSame(1, $product->fresh()->stock_reservado);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $client->id,
        ]);
    }

    public function test_customer_can_cancel_request_and_cannot_cancel_another_customers_request(): void
    {
        $owner = $this->user('DueÃ±o', 'whatsapp-owner@example.test', 'cliente');
        $other = $this->user('Otro', 'whatsapp-other@example.test', 'cliente');
        $product = $this->productWithStock();

        $this->actingAs($owner)->postJson(route('productos.reservar', $product))->assertOk();
        $reservation = Reserva::firstOrFail();

        $this->actingAs($other)
            ->patch(route('cliente.reservas.cancel', $reservation))
            ->assertNotFound();

        $this->actingAs($owner)
            ->patch(route('cliente.reservas.cancel', $reservation))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('expirada', $reservation->fresh()->estado);
        $this->assertNotNull($reservation->fresh()->cancelled_at);
        $this->assertSame(0, $product->fresh()->stock_reservado);
        $this->assertSame(1, $product->fresh()->stock_disponible);
    }

    public function test_customer_cancellation_releases_confirmed_stock(): void
    {
        $client = $this->user('Cliente', 'whatsapp-release@example.test', 'cliente');
        $admin = $this->user('Administrador', 'whatsapp-release-admin@example.test', 'admin');
        $product = $this->productWithStock();

        $this->actingAs($client)->postJson(route('productos.reservar', $product))->assertOk();
        $reservation = Reserva::firstOrFail();
        $this->actingAs($admin)->patch(route('admin.reservas.whatsapp.confirm', $reservation))->assertRedirect();
        $this->assertSame(1, $product->fresh()->stock_reservado);

        $this->actingAs($client)
            ->patch(route('cliente.reservas.cancel', $reservation))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(0, $product->fresh()->stock_reservado);
        $this->assertSame(1, $product->fresh()->stock_disponible);
        $this->assertNotNull($reservation->fresh()->cancelled_at);
    }

    public function test_expired_contact_request_is_closed_without_decrementing_stock(): void
    {
        $client = $this->user('Cliente', 'whatsapp-expired-request@example.test', 'cliente');
        $product = $this->productWithStock();

        $this->actingAs($client)->postJson(route('productos.reservar', $product))->assertOk();
        $reservation = Reserva::firstOrFail();
        $reservation->update(['expires_at' => now()->subMinute()]);

        $this->artisan('inventory:release-reservations')->assertExitCode(0);

        $this->assertSame('expirada', $reservation->fresh()->estado);
        $this->assertNull($reservation->fresh()->cancelled_at);
        $this->assertSame(0, $product->fresh()->stock_reservado);
        $this->assertSame(1, $product->fresh()->stock_disponible);
        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $client->id,
        ]);
    }

    public function test_expired_confirmed_reservation_releases_stock_automatically(): void
    {
        $client = $this->user('Cliente', 'whatsapp-expired-hold@example.test', 'cliente');
        $admin = $this->user('Administrador', 'whatsapp-expired-hold-admin@example.test', 'admin');
        $product = $this->productWithStock();

        $this->actingAs($client)->postJson(route('productos.reservar', $product))->assertOk();
        $reservation = Reserva::firstOrFail();
        $this->actingAs($admin)->patch(route('admin.reservas.whatsapp.confirm', $reservation))->assertRedirect();
        $reservation->update(['expires_at' => now()->subMinute()]);

        $this->artisan('inventory:release-reservations')->assertExitCode(0);

        $this->assertSame('expirada', $reservation->fresh()->estado);
        $this->assertNull($reservation->fresh()->cancelled_at);
        $this->assertSame(0, $product->fresh()->stock_reservado);
        $this->assertSame(1, $product->fresh()->stock_disponible);
    }

    public function test_admin_cannot_confirm_request_after_stock_was_taken(): void
    {
        $client = $this->user('Cliente', 'whatsapp-race@example.test', 'cliente');
        $admin = $this->user('Administrador', 'whatsapp-race-admin@example.test', 'admin');
        $product = $this->productWithStock();

        $this->actingAs($client)->postJson(route('productos.reservar', $product))->assertOk();
        $reservation = Reserva::firstOrFail();
        app(InventoryService::class)->reserveProduct($product->id, $admin->id);

        $this->actingAs($admin)
            ->patch(route('admin.reservas.whatsapp.confirm', $reservation))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('expirada', $reservation->fresh()->estado);
        $this->assertSame(1, $product->fresh()->stock_reservado);
        $this->assertSame(0, $product->fresh()->stock_disponible);
        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $client->id,
        ]);
    }
}

