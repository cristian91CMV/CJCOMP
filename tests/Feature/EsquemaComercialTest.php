<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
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
        return Producto::create(['sku' => 'TEST-01', 'nombre' => 'Producto', 'modelo' => 'Modelo', 'precio' => 20]);
    }

    public function test_compras_y_ventas_conservan_costos_y_precios_historicos(): void
    {
        $user = $this->usuario();
        $producto = $this->producto();
        $compra = Compra::create(['user_id' => $user->id, 'proveedor_nombre' => 'Proveedor', 'fecha' => now(), 'total' => '10.25']);
        $compra->detalles()->create(['producto_id' => $producto->id, 'descripcion' => 'Producto', 'cantidad' => 1, 'costo_unitario' => '10.2500']);
        $venta = Venta::create(['user_id' => $user->id, 'fecha' => now(), 'total' => '20.00']);
        $venta->detalles()->create(['producto_id' => $producto->id, 'descripcion' => 'Producto', 'cantidad' => 1, 'precio_unitario' => '20.00', 'costo_unitario' => '10.2500']);
        $producto->update(['precio' => 99, 'costo_pmp' => 50]);

        $this->assertSame('20.00', $venta->detalles()->first()->precio_unitario);
        $this->assertSame('10.2500', $compra->detalles()->first()->costo_unitario);
        $this->assertTrue($venta->usuario->is($user));
        $this->assertTrue($compra->detalles()->first()->producto->is($producto));
        $this->assertFalse(Schema::hasColumn('productos', 'imagen'));
    }

    public function test_no_se_puede_borrar_un_producto_con_historial_comercial(): void
    {
        $user = $this->usuario();
        $producto = $this->producto();
        $compra = Compra::create(['user_id' => $user->id, 'proveedor_nombre' => 'Proveedor', 'fecha' => now()]);
        $compra->detalles()->create(['producto_id' => $producto->id, 'descripcion' => 'Producto', 'cantidad' => 1, 'costo_unitario' => 10]);
        $this->expectException(QueryException::class);
        $producto->delete();
    }

    public function test_carga_multiple_y_edicion_agregan_imagenes_sin_perder_las_anteriores(): void
    {
        Storage::fake('public');
        $user = $this->usuario();
        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $user->assignRole('admin');
        $datos = ['sku' => 'GAL-01', 'nombre' => 'Galería', 'modelo' => 'Modelo', 'precio' => 20, 'stock_fisico' => 2];
        $this->actingAs($user)->post(route('admin.productos.store'), $datos + [
            'imagenes' => [UploadedFile::fake()->image('uno.jpg'), UploadedFile::fake()->image('dos.png')],
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.productos.index'));

        $producto = Producto::where('sku', 'GAL-01')->firstOrFail();
        $principal = $producto->imagen;
        $this->assertCount(2, $producto->imagenes);
        $this->put(route('admin.productos.update', $producto), $datos + [
            'imagenes' => [UploadedFile::fake()->image('tres.jpg')],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $producto->refresh();
        $this->assertCount(3, $producto->imagenes);
        $this->assertSame($principal, $producto->imagen);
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
            'sku' => 'INVALIDO', 'nombre' => 'Prueba', 'modelo' => 'Modelo', 'precio' => 20, 'stock_fisico' => 0,
            'imagenes' => [UploadedFile::fake()->create('archivo.pdf', 10, 'application/pdf')],
        ])->assertSessionHasErrors('imagenes.0');
        $this->assertDatabaseMissing('productos', ['sku' => 'INVALIDO']);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
