<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\DetalleVenta;
use App\Models\HistorialServicio;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AnalyticsServiceHistoryTest extends TestCase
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

    public function test_admin_analytics_uses_confirmed_sales_and_the_sale_date(): void
    {
        $admin = $this->user('Administrador', 'analytics-admin@example.test', 'admin');
        $clientUser = $this->user('Cliente', 'analytics-client@example.test', 'cliente');
        $client = Cliente::create([
            'user_id' => $clientUser->id,
            'nombre' => 'Cliente',
            'apellido_paterno' => 'Prueba',
        ]);
        $product = Producto::create([
            'nombre' => 'Producto de analítica',
            'marca' => 'CJCOMP',
            'precio' => 100,
        ]);

        $confirmedSale = Venta::create([
            'user_id' => $clientUser->id,
            'cliente_id' => $client->id,
            'fecha' => now(),
            'estado' => 'confirmada',
        ]);
        $detail = DetalleVenta::create([
            'venta_id' => $confirmedSale->id,
            'producto_id' => $product->id,
            'descripcion' => 'Producto de analítica',
            'cantidad' => 2,
            'precio_unitario' => 75,
            'costo_unitario' => 50,
        ]);
        DB::table('detalle_venta')
            ->where('id', $detail->id)
            ->update(['created_at' => now()->subYear(), 'updated_at' => now()->subYear()]);

        $draftSale = Venta::create([
            'user_id' => $clientUser->id,
            'cliente_id' => $client->id,
            'fecha' => now(),
            'estado' => 'borrador',
        ]);
        DetalleVenta::create([
            'venta_id' => $draftSale->id,
            'producto_id' => $product->id,
            'descripcion' => 'Venta pendiente',
            'cantidad' => 1,
            'precio_unitario' => 500,
            'costo_unitario' => 50,
        ]);

        $monthlyTotals = array_fill(0, 12, 0);
        $monthlyTotals[now()->month - 1] = 150;

        $response = $this->actingAs($admin)->get(route('admin.analitycs'));

        $response->assertOk();
        $this->assertStringContainsString('"mensuales":'.json_encode($monthlyTotals), $response->getContent());
        $this->assertStringContainsString('"anuales":[{"anio":'.now()->year.',"total":150}]', $response->getContent());
    }

    public function test_service_history_is_written_for_changes_and_cannot_be_deleted(): void
    {
        $clientUser = $this->user('Cliente', 'service-history-client@example.test', 'cliente');
        $client = Cliente::create([
            'user_id' => $clientUser->id,
            'nombre' => 'Cliente',
            'apellido_paterno' => 'Prueba',
        ]);
        $admin = $this->user('Administrador', 'service-history-admin@example.test', 'admin');

        $service = Servicio::create([
            'nombre_servicio' => 'Revisión de laptop',
            'descripcion' => 'Diagnóstico general',
            'estado' => 'pendiente',
            'fecha_agendada' => now()->toDateString(),
            'costo_servicio' => 50,
            'cliente_id' => $client->id,
        ]);

        $service->update(['estado' => 'en_progreso']);

        $this->actingAs($clientUser)
            ->get(route('public.servicios.mine'))
            ->assertOk()
            ->assertSee('Tu historial de atención')
            ->assertSee('Revisión de laptop')
            ->assertSee('Estado actualizado');
        $this->get(route('public.servicios.show', $service))
            ->assertOk()
            ->assertSee('Historial del servicio')
            ->assertSee('Pendiente')
            ->assertSee('En progreso');

        $this->actingAs($admin)
            ->delete(route('admin.servicios.destroy', $service))
            ->assertRedirect(route('admin.servicios.index'));

        $this->assertSoftDeleted('servicios', ['id' => $service->id]);
        $this->assertDatabaseHas('historial_servicios', [
            'servicio_id' => $service->id,
            'cliente_id' => $client->id,
            'evento' => 'estado_cambiado',
            'estado_anterior' => 'pendiente',
            'estado_nuevo' => 'en_progreso',
        ]);
        $this->assertDatabaseHas('historial_servicios', [
            'servicio_id' => $service->id,
            'evento' => 'servicio_archivado',
        ]);

        $this->delete(route('admin.clientes.destroy', $clientUser))
            ->assertSessionHasErrors('error');
        $this->assertDatabaseHas('users', ['id' => $clientUser->id]);

        $history = HistorialServicio::where('servicio_id', $service->id)->firstOrFail();
        try {
            $history->delete();
            $this->fail('El historial de servicios no debe poder eliminarse.');
        } catch (LogicException $exception) {
            $this->assertSame('El historial de servicios no se puede eliminar.', $exception->getMessage());
        }

        try {
            $service->forceDelete();
            $this->fail('No se debe eliminar físicamente un servicio con historial.');
        } catch (QueryException) {
            $this->assertDatabaseHas('historial_servicios', ['servicio_id' => $service->id]);
        }
    }

    public function test_service_history_migration_repairs_a_partially_created_table(): void
    {
        Schema::drop('historial_servicios');
        Schema::create('historial_servicios', function ($table): void {
            $table->bigIncrements('id');
            $table->string('servicio_id');
            $table->string('cliente_id');
            $table->string('usuario_id')->nullable();
            $table->string('evento', 40);
            $table->string('estado_anterior', 30)->nullable();
            $table->string('estado_nuevo', 30)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        $migration = require database_path('migrations/2026_11_10_000004_create_historial_servicios_table.php');
        $migration->up();

        $this->assertSame(
            Schema::getColumnType('servicios', 'id'),
            Schema::getColumnType('historial_servicios', 'servicio_id')
        );
        $this->assertSame(
            Schema::getColumnType('clientes', 'id'),
            Schema::getColumnType('historial_servicios', 'cliente_id')
        );
        $this->assertSame(
            Schema::getColumnType('users', 'id'),
            Schema::getColumnType('historial_servicios', 'usuario_id')
        );
        $this->assertCount(3, Schema::getForeignKeys('historial_servicios'));
    }
}
