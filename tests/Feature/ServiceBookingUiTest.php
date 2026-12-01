<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ServiceBookingUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_view_and_submit_the_service_booking_form(): void
    {
        Role::firstOrCreate(['name' => 'cliente', 'guard_name' => 'web']);

        $user = User::create([
            'name' => 'Cliente de prueba',
            'email' => 'booking-client@example.test',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole('cliente');

        $client = Cliente::create([
            'user_id' => $user->id,
            'nombre' => 'Cliente',
            'apellido_paterno' => 'Prueba',
        ]);

        $this->actingAs($user)
            ->get(route('public.servicios.create'))
            ->assertOk()
            ->assertSee('AGENDA TU')
            ->assertSee('Datos de la solicitud')
            ->assertSee('Equipo o tipo de servicio')
            ->assertSee('¿Qué problema presenta?')
            ->assertSee('Fecha en que deseas traer el equipo')
            ->assertSee('min="'.today()->toDateString().'"', false)
            ->assertSee('max="'.today()->addYear()->toDateString().'"', false)
            ->assertDontSee('assets/js/servicios/servicios.js')
            ->assertDontSee('assets/js/usuarios/usuarios.js')
            ->assertDontSee('livewire.js')
            ->assertSee(route('public.servicios.store'));

        $this->post(route('public.servicios.store'), [
            'nombre_servicio' => 'Laptop de prueba',
            'descripcion' => 'No enciende',
            'fecha_agendada' => now()->addDay()->toDateString(),
        ])
            ->assertRedirect(route('public.servicios.mine'))
            ->assertSessionHas('success', 'Servicio agendado correctamente.');

        $this->assertDatabaseHas('servicios', [
            'cliente_id' => $client->id,
            'nombre_servicio' => 'Laptop de prueba',
            'descripcion' => 'No enciende',
            'estado' => 'pendiente',
        ]);
        $this->assertDatabaseHas('historial_servicios', [
            'cliente_id' => $client->id,
            'evento' => 'servicio_creado',
            'estado_nuevo' => 'pendiente',
        ]);
    }

    public function test_customer_cannot_book_a_service_in_the_past_or_beyond_one_year(): void
    {
        Role::firstOrCreate(['name' => 'cliente', 'guard_name' => 'web']);

        $user = User::create([
            'name' => 'Cliente de prueba',
            'email' => 'booking-dates-client@example.test',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole('cliente');
        Cliente::create([
            'user_id' => $user->id,
            'nombre' => 'Cliente',
            'apellido_paterno' => 'Prueba',
        ]);

        $payload = [
            'nombre_servicio' => 'Laptop de prueba',
            'descripcion' => 'No enciende',
        ];

        $this->actingAs($user)
            ->post(route('public.servicios.store'), [
                ...$payload,
                'fecha_agendada' => today()->subDay()->toDateString(),
            ])
            ->assertSessionHasErrors('fecha_agendada');

        $this->actingAs($user)
            ->post(route('public.servicios.store'), [
                ...$payload,
                'fecha_agendada' => today()->addYear()->addDay()->toDateString(),
            ])
            ->assertSessionHasErrors('fecha_agendada');
    }
}
