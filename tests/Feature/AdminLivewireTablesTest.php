<?php

namespace Tests\Feature;

use App\Livewire\Admin\ClientOrderTable;
use App\Livewire\Admin\ClientServiceTable;
use App\Livewire\Admin\ClientTable;
use App\Livewire\Admin\ProductTable;
use App\Livewire\Admin\ServiceTable;
use App\Livewire\Admin\UserTable;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminLivewireTablesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

        $admin = User::create([
            'name' => 'Administrador',
            'email' => 'admin@example.test',
            'password' => bcrypt('password'),
        ]);
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_admin_tables_render_with_livewire_and_handle_empty_results(): void
    {
        Role::firstOrCreate(['name' => 'cliente', 'guard_name' => 'web']);
        $this->actingAs($this->admin());

        Livewire::test(ProductTable::class)
            ->assertSee('No hay productos que coincidan con la búsqueda.');
        Livewire::test(ClientTable::class)
            ->assertSee('No hay clientes que coincidan con la búsqueda.');
        Livewire::test(ServiceTable::class)
            ->assertSee('No hay servicios que coincidan con la búsqueda.');
        Livewire::test(UserTable::class)
            ->assertSee('No hay usuarios que coincidan con la búsqueda.');
        Livewire::test(ClientServiceTable::class, ['userId' => 999])
            ->assertSee('Este cliente no tiene servicios registrados.');
        Livewire::test(ClientOrderTable::class, ['userId' => 999])
            ->assertSee('Este cliente no tiene compras registradas.');

        $this->get(route('admin.productos.index'))
            ->assertOk()
            ->assertSee('No hay productos que coincidan con la búsqueda.');
        $this->get(route('admin.productos.catalogo'))
            ->assertOk()
            ->assertSee('Catálogo')
            ->assertSee(route('admin.productos.index'))
            ->assertSee('Lista de productos');
        $this->get(route('admin.clientes.index'))
            ->assertOk()
            ->assertSee('No hay clientes que coincidan con la búsqueda.');
        $this->get(route('admin.servicios.index'))
            ->assertOk()
            ->assertSee('No hay servicios que coincidan con la búsqueda.');
        $this->get(route('admin.usuarios.index'))
            ->assertOk()
            ->assertSee('No hay usuarios que coincidan con la búsqueda.');

        $client = User::create([
            'name' => 'Cliente',
            'email' => 'cliente@example.test',
            'password' => bcrypt('password'),
        ]);
        $client->assignRole('cliente');
        Cliente::create([
            'user_id' => $client->id,
            'nombre' => 'Cliente',
            'apellido_paterno' => 'Prueba',
        ]);

        $this->get(route('admin.clientes.show', $client))
            ->assertOk()
            ->assertSee('Este cliente no tiene servicios registrados.')
            ->assertSee('Este cliente no tiene compras registradas.');
    }

    public function test_product_table_search_and_filters_apply_to_database_results(): void
    {
        $this->actingAs($this->admin());

        Producto::create([
            'sku' => 'FILTRO-A',
            'nombre' => 'Producto categoría A',
            'modelo' => 'Modelo A',
            'precio' => 10,
            'stock_fisico' => 10,
            'stock_reservado' => 0,
            'stock_seguridad' => 2,
            'categoria_abc' => 'A',
        ]);
        Producto::create([
            'sku' => 'FILTRO-B',
            'nombre' => 'Producto categoría B',
            'modelo' => 'Modelo B',
            'precio' => 20,
            'stock_fisico' => 10,
            'stock_reservado' => 0,
            'stock_seguridad' => 2,
            'categoria_abc' => 'B',
        ]);

        Livewire::test(ProductTable::class)
            ->assertSee('Producto categoría A')
            ->assertSee('Producto categoría B')
            ->set('filterComponents.categoria_abc', 'A')
            ->assertSee('Producto categoría A')
            ->assertDontSee('Producto categoría B')
            ->set('search', 'FILTRO-A')
            ->assertSee('Producto categoría A')
            ->assertDontSee('Producto categoría B');
    }

    public function test_client_and_user_tables_render_populated_rows(): void
    {
        Role::firstOrCreate(['name' => 'cliente', 'guard_name' => 'web']);
        $admin = $this->admin();
        $this->actingAs($admin);

        $client = User::create([
            'name' => 'Cliente de prueba',
            'email' => 'cliente-tabla@example.test',
            'password' => bcrypt('password'),
        ]);
        $client->assignRole('cliente');
        Cliente::create([
            'user_id' => $client->id,
            'nombre' => 'Cliente de prueba',
            'apellido_paterno' => 'Tabla',
        ]);

        $otherAdmin = User::create([
            'name' => 'Administrador de prueba',
            'email' => 'admin-tabla@example.test',
            'password' => bcrypt('password'),
        ]);
        $otherAdmin->assignRole('admin');

        Livewire::test(ClientTable::class)
            ->assertSee('Cliente de prueba')
            ->assertSee('0');
        Livewire::test(UserTable::class)
            ->assertSee('Administrador de prueba')
            ->assertSee('admin', false)
            ->assertSee('cliente', false);
    }
}
