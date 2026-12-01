<?php

namespace Tests\Feature;

use App\Livewire\Admin\KardexTable;
use App\Livewire\Admin\SaleTable;
use App\Livewire\Admin\SupplierPurchaseTable;
use App\Livewire\Client\PurchaseTable;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Kardex;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ComercialLivewireTablesTest extends TestCase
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

    private function product(string $name): Producto
    {
        return Producto::create([
            'nombre' => $name,
            'marca' => 'Marca',
            'precio' => 100,
        ]);
    }

    private function cliente(User $user, string $name): Cliente
    {
        return Cliente::create([
            'user_id' => $user->id,
            'nombre' => $name,
            'apellido_paterno' => 'Prueba',
        ]);
    }

    public function test_admin_commercial_tables_render_and_apply_filters_and_search(): void
    {
        $admin = $this->user('Administrador', 'admin-commerce@example.test', 'admin');
        $clientUser = $this->user('Cliente comercial', 'client-commerce@example.test', 'cliente');
        $client = $this->cliente($clientUser, 'Cliente comercial');
        $product = $this->product('Producto comercial');
        $compra = Compra::create([
            'user_id' => $admin->id,
            'razon_social' => 'Proveedor comercial',
            'nit' => '123456',
            'fecha' => now(),
            'estado' => 'confirmada',
        ]);
        $compra->detalles()->create([
            'producto_id' => $product->id,
            'descripcion' => $product->nombre,
            'cantidad_compra' => 1,
            'costo_compra' => 100,
        ]);
        $venta = Venta::create([
            'user_id' => $admin->id,
            'cliente_id' => $client->id,
            'fecha' => now(),
            'estado' => 'confirmada',
        ]);
        $venta->detalles()->create([
            'producto_id' => $product->id,
            'descripcion' => $product->nombre,
            'cantidad' => 1,
            'precio_unitario' => 150,
            'costo_unitario' => 100,
        ]);
        Kardex::create([
            'producto_id' => $product->id,
            'fecha' => now(),
            'tipo_movimiento' => 'entrada',
            'cantidad_movimiento' => 1,
            'costo_movimiento' => 100,
            'compra_id' => $compra->id,
        ]);
        $this->assertSame($compra->id, Kardex::firstOrFail()->compra_id);
        $this->assertTrue(Kardex::firstOrFail()->compra->is($compra));

        $this->actingAs($admin);

        $this->get(route('admin.ventas.index'))
            ->assertOk()
            ->assertSee('150.00 Bs');

        Livewire::test(KardexTable::class)
            ->assertSee($product->nombre)
            ->set('filterComponents.tipo_movimiento', 'entrada')
            ->assertSee('Compra #'.$compra->id)
            ->set('search', 'Producto comercial')
            ->assertSee('Entrada');

        Livewire::test(SaleTable::class)
            ->assertSee('Cliente comercial')
            ->assertSee($product->nombre)
            ->assertSee('150.00 Bs')
            ->set('filterComponents.estado', 'confirmada')
            ->set('search', 'Cliente comercial')
            ->assertSee('Confirmada');

        Livewire::test(SupplierPurchaseTable::class)
            ->assertSee('Proveedor comercial')
            ->assertSee($product->nombre)
            ->assertSee('100.00 Bs')
            ->assertSee(route('admin.compras.show', $compra))
            ->set('filterComponents.estado', 'confirmada')
            ->set('search', 'Proveedor comercial')
            ->assertSee('Confirmada');
    }

    public function test_admin_can_view_supplier_purchase_details_and_clients_cannot(): void
    {
        $admin = $this->user('Administrador', 'admin-purchase-detail@example.test', 'admin');
        $client = $this->user('Cliente', 'client-purchase-detail@example.test', 'cliente');
        $firstProduct = $this->product('Producto detalle A');
        $secondProduct = $this->product('Producto detalle B');
        $purchase = Compra::create([
            'user_id' => $admin->id,
            'razon_social' => 'Proveedor detalle',
            'nit' => '987654321',
            'comprobante' => 'FACTURA-DEMO-45',
            'fecha' => now(),
            'estado' => 'confirmada',
            'observaciones' => 'Compra para validar el detalle.',
        ]);
        $purchase->detalles()->create([
            'producto_id' => $firstProduct->id,
            'descripcion' => $firstProduct->nombre,
            'cantidad_compra' => 2,
            'costo_compra' => '10.2500',
        ]);
        $purchase->detalles()->create([
            'producto_id' => $secondProduct->id,
            'descripcion' => $secondProduct->nombre,
            'cantidad_compra' => 3,
            'costo_compra' => '5.5000',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.compras.show', $purchase))
            ->assertOk()
            ->assertSee('Productos comprados')
            ->assertSee($firstProduct->nombre)
            ->assertSee($secondProduct->nombre)
            ->assertSee('10.2500 Bs')
            ->assertSee('20.50 Bs')
            ->assertSee('16.50 Bs')
            ->assertSee('37.00 Bs')
            ->assertSee('FACTURA-DEMO-45')
            ->assertSee('Compra para validar el detalle.');

        $this->actingAs($client)
            ->get(route('admin.compras.show', $purchase))
            ->assertForbidden();
    }

    public function test_client_purchase_table_only_shows_confirmed_sales_for_signed_in_client(): void
    {
        $admin = $this->user('Administrador', 'admin-client-purchases@example.test', 'admin');
        $clientUser = $this->user('Cliente', 'client-purchases@example.test', 'cliente');
        $otherClientUser = $this->user('Otro cliente', 'other-purchases@example.test', 'cliente');
        $client = $this->cliente($clientUser, 'Cliente');
        $otherClient = $this->cliente($otherClientUser, 'Otro cliente');
        $clientProduct = $this->product('Compra propia');
        $otherProduct = $this->product('Compra ajena');

        $sale = Venta::create([
            'user_id' => $admin->id,
            'cliente_id' => $client->id,
            'fecha' => now(),
            'estado' => 'confirmada',
        ]);
        $sale->detalles()->create([
            'producto_id' => $clientProduct->id,
            'descripcion' => $clientProduct->nombre,
            'cantidad' => 1,
            'precio_unitario' => 100,
            'costo_unitario' => 75,
        ]);
        $otherSale = Venta::create([
            'user_id' => $admin->id,
            'cliente_id' => $otherClient->id,
            'fecha' => now(),
            'estado' => 'confirmada',
        ]);
        $otherSale->detalles()->create([
            'producto_id' => $otherProduct->id,
            'descripcion' => $otherProduct->nombre,
            'cantidad' => 1,
            'precio_unitario' => 100,
            'costo_unitario' => 75,
        ]);

        $this->actingAs($clientUser);

        Livewire::test(PurchaseTable::class)
            ->assertSee($clientProduct->nombre)
            ->assertSee('100.00 Bs')
            ->assertDontSee($otherProduct->nombre);
    }
}
