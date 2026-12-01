<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserCustomerNormalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_stores_username_on_user_and_email_login_still_works(): void
    {
        Role::firstOrCreate(['name' => 'cliente', 'guard_name' => 'web']);

        $this->get(route('register'))->assertOk();
        $this->post(route('register'), [
            'usuario' => 'cliente-demo',
            'name' => 'Nombre',
            'apellido_paterno' => 'Apellido',
            'email' => 'cliente@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('cliente.inicio'));

        $user = User::where('email', 'cliente@example.test')->firstOrFail();
        $this->assertSame('cliente-demo', $user->username);
        $this->assertSame($user->id, $user->cliente->user_id);
        $this->assertFalse(Schema::hasColumn('clientes', 'usuario'));

        $this->post(route('logout'));
        $this->post(route('login'), [
            'email' => 'cliente@example.test',
            'password' => 'password123',
        ])->assertRedirect('/cliente/inicio');

        $this->assertAuthenticatedAs($user);
    }

    public function test_customer_has_one_fiscal_profile_and_migration_is_safe_to_rerun(): void
    {
        $user = User::create([
            'name' => 'Cliente',
            'username' => 'cliente-fiscal',
            'email' => 'fiscal@example.test',
            'password' => bcrypt('password'),
        ]);
        $client = Cliente::create([
            'user_id' => $user->id,
            'nombre' => 'Cliente',
            'apellido_paterno' => 'Prueba',
        ]);
        $profile = $client->datosFiscales()->create([
            'razon_social' => 'Empresa de Prueba S.R.L.',
            'nit' => '123456789',
        ]);

        $legacyUser = User::create([
            'name' => 'Cliente histórico',
            'email' => 'historico@example.test',
            'password' => bcrypt('password'),
        ]);
        $legacyClient = Cliente::create([
            'user_id' => $legacyUser->id,
            'nombre' => 'Cliente histórico',
            'apellido_paterno' => 'Prueba',
        ]);
        Schema::table('clientes', function ($table): void {
            $table->string('usuario')->nullable();
        });
        DB::table('clientes')->where('id', $legacyClient->id)->update(['usuario' => 'usuario-historico']);
        $legacySale = Venta::create([
            'user_id' => $legacyUser->id,
            'cliente_id' => $legacyClient->id,
            'fecha' => now(),
            'estado' => 'confirmada',
        ]);
        $legacySale->datosFiscales()->create([
            'razon_social' => 'Razón Histórica S.R.L.',
            'nit' => '987654321',
        ]);

        $migration = require base_path('database/migrations/2026_11_10_000003_normalize_user_customer_and_fiscal_data.php');
        Schema::table('datos_fiscales', function (Blueprint $table): void {
            $table->dropForeign(['cliente_id']);
        });
        $migration->up();

        $this->assertSame($profile->id, $client->fresh()->datosFiscales->id);
        $this->assertSame('Empresa de Prueba S.R.L.', $client->fresh()->datosFiscales->razon_social);
        $this->assertSame('cliente-fiscal', $user->fresh()->username);
        $this->assertSame('usuario-historico', $legacyUser->fresh()->username);
        $this->assertSame('Razón Histórica S.R.L.', $legacyClient->fresh()->datosFiscales->razon_social);
        $this->assertSame('987654321', $legacyClient->fresh()->datosFiscales->nit);
        $this->assertFalse(Schema::hasColumn('clientes', 'usuario'));
        $this->assertTrue(collect(Schema::getForeignKeys('datos_fiscales'))->contains(
            fn (array $key): bool => $key['columns'] === ['cliente_id']
                && $key['foreign_table'] === 'clientes'
                && $key['foreign_columns'] === ['id']
        ));
    }
}
