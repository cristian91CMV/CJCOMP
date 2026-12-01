<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\Cliente;
use App\Models\Kardex;
use App\Models\Producto;
use App\Models\ProductoItem;
use App\Models\Reserva;
use App\Models\User;
use App\Models\Venta;
use App\Services\InventoryService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EsquemaComercialTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(): User
    {
        return User::create(['name' => 'Prueba', 'email' => 'prueba@example.test', 'password' => bcrypt('password')]);
    }

    private function producto(): Producto
    {
        return Producto::create(['nombre' => 'Producto', 'marca' => 'Marca', 'precio' => 20]);
    }

    public function test_compras_y_ventas_conservan_costos_y_precios_historicos(): void
    {
        $user = $this->usuario();
        $producto = $this->producto();
        $compra = Compra::create(['user_id' => $user->id, 'razon_social' => 'Proveedor', 'nit' => '123456', 'fecha' => now()]);
        $compra->detalles()->create(['producto_id' => $producto->id, 'descripcion' => 'Producto', 'cantidad_compra' => 1, 'costo_compra' => '10.2500']);
        $venta = Venta::create(['user_id' => $user->id, 'fecha' => now()]);
        $venta->detalles()->create(['producto_id' => $producto->id, 'descripcion' => 'Producto', 'cantidad' => 1, 'precio_unitario' => '20.00', 'costo_unitario' => '10.2500']);
        $producto->update(['precio' => 99]);

        $this->assertSame('20.00', $venta->detalles()->first()->precio_unitario);
        $this->assertSame('10.2500', $compra->detalles()->first()->costo_compra);
        $this->assertSame('20.00', $venta->total);
        $this->assertSame('10.25', $compra->total);
        $this->assertTrue($venta->usuario->is($user));
        $this->assertTrue($compra->detalles()->first()->producto->is($producto));
        $this->assertFalse(Schema::hasColumn('productos', 'imagen'));
        $this->assertFalse(Schema::hasColumn('productos', 'sku'));
        $this->assertFalse(Schema::hasColumn('productos', 'modelo'));
        $this->assertFalse(Schema::hasColumn('productos', 'costo_pmp'));
        $this->assertTrue(Schema::hasColumn('productos', 'stock'));
        $this->assertTrue(Schema::hasColumn('productos_items', 'numero_serie'));
        $this->assertTrue(Schema::hasTable('kardex'));
        $this->assertFalse(Schema::hasColumn('ventas', 'total'));
        $this->assertFalse(Schema::hasColumn('compras', 'total'));
        $this->assertFalse(Schema::hasColumn('ventas', 'cliente_nombre'));
        $this->assertFalse(Schema::hasColumn('ventas', 'cliente_documento'));
        $this->assertFalse(Schema::hasColumn('ventas', 'razon_social'));
        $this->assertFalse(Schema::hasColumn('ventas', 'nit'));
        $this->assertFalse(Schema::hasColumn('ventas', 'comprobante'));
        $this->assertTrue(Schema::hasTable('datos_fiscales_venta'));
        $this->assertTrue(Schema::hasColumn('kardex', 'cantidad_movimiento'));
        $this->assertTrue(Schema::hasColumn('kardex', 'costo_movimiento'));
        $this->assertFalse(Schema::hasColumn('kardex', 'cantidad'));
        $this->assertFalse(Schema::hasColumn('kardex', 'costo_unitario'));
    }

    public function test_compra_registra_entrada_y_series_en_el_kardex(): void
    {
        $user = $this->usuario();
        $producto = $this->producto();
        $compra = Compra::create([
            'user_id' => $user->id,
            'razon_social' => 'Proveedor',
            'nit' => '123456',
            'fecha' => now(),
        ]);

        $actualizado = app(InventoryService::class)->registerEntry(
            $producto->id,
            2,
            3000,
            ['SERIE-101', 'SERIE-102'],
            $compra->id
        );
        $otroProducto = Producto::create(['nombre' => 'Producto adicional', 'marca' => 'Marca', 'precio' => 30]);
        app(InventoryService::class)->registerEntry(
            $otroProducto->id,
            1,
            2500,
            ['SERIE-103'],
            $compra->id
        );

        $this->assertSame(2, $actualizado->stock);
        $this->assertCount(2, $producto->items()->get());
        $this->assertDatabaseHas('detalle_compra', [
            'compra_id' => $compra->id,
            'producto_id' => $producto->id,
            'cantidad_compra' => 2,
            'costo_compra' => '3000.0000',
        ]);
        $this->assertDatabaseHas('kardex', [
            'producto_id' => $producto->id,
            'compra_id' => $compra->id,
            'tipo_movimiento' => 'entrada',
            'cantidad_movimiento' => 2,
            'costo_movimiento' => '3000.0000',
        ]);
        $this->assertDatabaseHas('detalle_compra', [
            'compra_id' => $compra->id,
            'producto_id' => $otroProducto->id,
            'cantidad_compra' => 1,
            'costo_compra' => '2500.0000',
        ]);
        $this->assertSame('8500.00', $compra->fresh()->total);
    }

    public function test_venta_confirmada_registra_salida_y_conserva_precio_y_costo(): void
    {
        $user = $this->usuario();
        $producto = $this->producto();
        app(InventoryService::class)->registerEntry($producto->id, 1, 3000, ['SERIE-201']);
        $reserva = app(InventoryService::class)->reserveProduct($producto->id, $user->id);
        $venta = Venta::create(['user_id' => $user->id, 'fecha' => now()]);

        app(InventoryService::class)->confirmSale($reserva->id, [], $venta->id);

        $this->assertSame(0, $producto->fresh()->stock);
        $this->assertSame(0, $producto->fresh()->stock_reservado);
        $this->assertSame('confirmada', $venta->fresh()->estado);
        $this->assertDatabaseHas('detalle_venta', [
            'venta_id' => $venta->id,
            'producto_id' => $producto->id,
            'cantidad' => 1,
            'precio_unitario' => '20.00',
            'costo_unitario' => '3000.0000',
        ]);
        $this->assertDatabaseHas('kardex', [
            'producto_id' => $producto->id,
            'venta_id' => $venta->id,
            'tipo_movimiento' => 'salida',
            'cantidad_movimiento' => 1,
            'costo_movimiento' => '3000.0000',
        ]);
        $this->assertSame('vendido', ProductoItem::where('numero_serie', 'SERIE-201')->value('estado'));
        $this->assertSame('confirmada', Reserva::findOrFail($reserva->id)->estado);
    }

    public function test_totals_follow_detail_changes_and_empty_documents_total_zero(): void
    {
        $user = $this->usuario();
        $product = $this->producto();
        $sale = Venta::create(['user_id' => $user->id, 'fecha' => now()]);
        $purchase = Compra::create(['user_id' => $user->id, 'razon_social' => 'Proveedor', 'fecha' => now()]);

        $this->assertSame('0.00', $sale->total);
        $this->assertSame('0.00', $purchase->total);

        $saleDetail = $sale->detalles()->create([
            'producto_id' => $product->id,
            'descripcion' => $product->nombre,
            'cantidad' => 2,
            'precio_unitario' => '12.50',
            'costo_unitario' => '8.0000',
        ]);
        $sale->detalles()->create([
            'producto_id' => $product->id,
            'descripcion' => 'Producto adicional',
            'cantidad' => 1,
            'precio_unitario' => '5.00',
            'costo_unitario' => '3.0000',
        ]);
        $purchaseDetail = $purchase->detalles()->create([
            'producto_id' => $product->id,
            'descripcion' => $product->nombre,
            'cantidad_compra' => 3,
            'costo_compra' => '7.2500',
        ]);
        $purchase->detalles()->create([
            'producto_id' => $product->id,
            'descripcion' => 'Producto adicional',
            'cantidad_compra' => 2,
            'costo_compra' => '3.5000',
        ]);

        $this->assertSame('30.00', $sale->fresh()->total);
        $this->assertSame('28.75', $purchase->fresh()->total);

        $saleDetail->update(['cantidad' => 4, 'precio_unitario' => '15.00']);
        $purchaseDetail->update(['cantidad_compra' => 5, 'costo_compra' => '9.0000']);

        $this->assertSame('65.00', $sale->fresh()->total);
        $this->assertSame('52.00', $purchase->fresh()->total);
    }

    public function test_no_se_puede_borrar_un_producto_con_historial_comercial(): void
    {
        $user = $this->usuario();
        $producto = $this->producto();
        $compra = Compra::create(['user_id' => $user->id, 'razon_social' => 'Proveedor', 'nit' => '123456', 'fecha' => now()]);
        $compra->detalles()->create(['producto_id' => $producto->id, 'descripcion' => 'Producto', 'cantidad_compra' => 1, 'costo_compra' => 10]);
        $this->expectException(QueryException::class);
        $producto->delete();
    }

    public function test_carga_multiple_y_edicion_agregan_imagenes_sin_perder_las_anteriores(): void
    {
        Storage::fake('public');
        $user = $this->usuario();
        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $user->assignRole('admin');
        $this->actingAs($user)->get(route('admin.productos.create'))
            ->assertOk()
            ->assertSee('Números de serie');
        $datos = ['nombre' => 'Galería', 'marca' => 'Marca', 'precio' => 20, 'stock' => 2, 'seriales' => "SERIE-1\nSERIE-2"];
        $this->actingAs($user)->post(route('admin.productos.store'), $datos + [
            'imagenes' => [UploadedFile::fake()->image('uno.jpg'), UploadedFile::fake()->image('dos.png')],
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.productos.index'));

        $producto = Producto::where('nombre', 'Galería')->firstOrFail();
        $principal = $producto->imagen;
        $this->assertCount(2, $producto->imagenes);
        $this->put(route('admin.productos.update', $producto), [
            'nombre' => 'Galería',
            'marca' => 'Marca',
            'precio' => 20,
            'seriales' => "SERIE-3\n",
            'imagenes' => [UploadedFile::fake()->image('tres.jpg')],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $producto->refresh();
        $this->assertCount(3, $producto->imagenes);
        $this->assertCount(3, $producto->items);
        $this->assertSame(3, $producto->stock);
        $this->assertDatabaseHas('kardex', [
            'producto_id' => $producto->id,
            'tipo_movimiento' => 'entrada',
            'cantidad_movimiento' => 1,
        ]);
        $this->assertSame($principal, $producto->imagen);
        $this->get(route('admin.productos.show', $producto))
            ->assertOk()
            ->assertSee('SERIE-1')
            ->assertSee('Precio');
        $this->app['auth']->logout();
        $this->get(route('public.productos.show', $producto))
            ->assertOk()
            ->assertSee('Precio actual')
            ->assertDontSee('SERIE-1');
        foreach ($producto->imagenes as $imagen) {
            Storage::disk('public')->assertExists($imagen->ruta);
        }
    }

    public function test_imagen_invalida_no_crea_producto(): void
    {
        Storage::fake('public');
        $user = $this->usuario();
        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $user->assignRole('admin');
        $this->actingAs($user)->post(route('admin.productos.store'), [
            'nombre' => 'Prueba', 'marca' => 'Marca', 'precio' => 20, 'stock' => 0,
            'imagenes' => [UploadedFile::fake()->create('archivo.pdf', 10, 'application/pdf')],
        ])->assertSessionHasErrors('imagenes.0');
        $this->assertDatabaseMissing('productos', ['nombre' => 'Prueba']);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_stock_inicial_debe_tener_un_numero_de_serie_por_unidad(): void
    {
        Storage::fake('public');
        $user = $this->usuario();
        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $user->assignRole('admin');

        $this->actingAs($user)->post(route('admin.productos.store'), [
            'nombre' => 'Producto incompleto',
            'marca' => 'Marca',
            'precio' => 20,
            'stock' => 2,
            'seriales' => "SERIE-UNO\n",
        ])->assertSessionHasErrors('seriales');

        $this->assertDatabaseMissing('productos', ['nombre' => 'Producto incompleto']);
        $this->assertDatabaseMissing('kardex', ['tipo_movimiento' => 'entrada']);
    }

    public function test_admin_puede_ver_compras_ventas_kardex_y_registrar_compra_de_proveedor(): void
    {
        Storage::fake('public');
        $admin = $this->usuario();
        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $admin->assignRole('admin');
        $producto = $this->producto();
        $this->actingAs($admin);

        $this->get(route('admin.compras.index'))->assertOk()->assertSee('Compras de proveedores');
        $this->get(route('admin.compras.create'))->assertOk()->assertSee('Números de serie');
        $this->get(route('admin.ventas.index'))->assertOk()->assertSee('Ventas');
        $this->get(route('admin.kardex.index'))->assertOk()->assertSee('Kardex de inventario');

        $this->post(route('admin.compras.store'), [
            'razon_social' => 'Proveedor de prueba',
            'nit' => '123456',
            'fecha' => now()->format('Y-m-d H:i:s'),
            'detalles' => [[
                'producto_id' => $producto->id,
                'cantidad_compra' => 2,
                'costo_compra' => 3000,
                'seriales' => "PROV-001\nPROV-002",
            ]],
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.compras.index'));

        $this->assertSame(2, $producto->fresh()->stock);
        $this->assertDatabaseHas('compras', ['razon_social' => 'Proveedor de prueba', 'estado' => 'confirmada']);
        $this->assertDatabaseHas('detalle_compra', ['producto_id' => $producto->id, 'cantidad_compra' => 2]);
        $this->assertDatabaseHas('kardex', [        'producto_id' => $producto->id, 'tipo_movimiento' => 'entrada', 'cantidad_movimiento' => 2]);
    }

    public function test_historial_de_compras_solo_esta_disponible_para_clientes_y_muestra_sus_ventas(): void
    {
        Role::create(['name' => 'cliente', 'guard_name' => 'web']);
        $clienteUser = $this->usuario();
        $clienteUser->assignRole('cliente');
        $cliente = Cliente::create([
            'user_id' => $clienteUser->id,
            'nombre' => 'Cliente',
            'apellido_paterno' => 'Prueba',
        ]);
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin-compras@example.test',
            'password' => bcrypt('password'),
        ]);
        $producto = $this->producto();
        $venta = Venta::create([
            'user_id' => $admin->id,
            'cliente_id' => $cliente->id,
            'fecha' => now(),
            'estado' => 'confirmada',
        ]);
        $venta->detalles()->create([
            'producto_id' => $producto->id,
            'descripcion' => $producto->nombre,
            'cantidad' => 1,
            'precio_unitario' => 20,
            'costo_unitario' => 10,
        ]);

        $this->actingAs($clienteUser)
            ->get(route('cliente.compras.index'))
            ->assertOk()
            ->assertSee('Mis compras')
            ->assertSee($producto->nombre)
            ->assertSee('Mis compras', false);

        $this->app['auth']->logout();
        $this->get(route('cliente.compras.index'))->assertRedirect(route('login'));
    }
}
