<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\ProductoItem;
use App\Models\Reserva;
use App\Models\User;
use App\Models\Venta;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductInventoryAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

        $admin = User::create([
            'name' => 'Administrador',
            'email' => 'inventory-admin@example.test',
            'password' => bcrypt('password'),
        ]);
        $admin->assignRole('admin');

        return $admin;
    }

    private function product(): Producto
    {
        return Producto::create([
            'nombre' => 'Producto con serie',
            'marca' => 'Marca',
            'precio' => 100,
        ]);
    }

    public function test_admin_can_correct_available_serial_numbers_but_not_sold_history(): void
    {
        $admin = $this->admin();
        $product = $this->product();
        app(InventoryService::class)->registerEntry($product->id, 2, 60, ['SERIE-ORIGINAL-1', 'SERIE-ORIGINAL-2']);
        $items = $product->items()->orderBy('id')->get();

        $this->actingAs($admin)
            ->get(route('admin.productos.show', $product))
            ->assertOk()
            ->assertSee('SERIE-ORIGINAL-1')
            ->assertSee('text-dark');

        $this->put(route('admin.productos.update', $product), [
            'nombre' => $product->nombre,
            'marca' => $product->marca,
            'precio' => $product->precio,
            'seriales_existentes' => [
                $items[0]->id => 'SERIE-CORREGIDA-1',
                $items[1]->id => 'SERIE-ORIGINAL-2',
            ],
            'seriales' => [],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('productos_items', [
            'id' => $items[0]->id,
            'numero_serie' => 'SERIE-CORREGIDA-1',
        ]);

        $client = User::create([
            'name' => 'Cliente',
            'email' => 'inventory-client@example.test',
            'password' => bcrypt('password'),
        ]);
        $reservation = app(InventoryService::class)->reserveProduct($product->id, $client->id);
        $sale = Venta::create([
            'user_id' => $admin->id,
            'fecha' => now(),
            'estado' => 'borrador',
        ]);
        app(InventoryService::class)->confirmSale($reservation->id, [], $sale->id);

        $soldItem = ProductoItem::where('numero_serie', 'SERIE-CORREGIDA-1')->firstOrFail();
        $this->put(route('admin.productos.update', $product), [
            'nombre' => $product->nombre,
            'marca' => $product->marca,
            'precio' => $product->precio,
            'seriales_existentes' => [
                $soldItem->id => 'NO-DEBE-CAMBIAR',
            ],
            'seriales' => [],
        ])->assertSessionHasErrors('seriales_existentes');

        $this->assertSame('SERIE-CORREGIDA-1', $soldItem->fresh()->numero_serie);
    }

    public function test_admin_dashboard_handles_reserved_stock_exceeding_stock_and_login_redirects_cleanly(): void
    {
        $admin = $this->admin();
        Role::firstOrCreate(['name' => 'cliente', 'guard_name' => 'web']);
        $loginPage = $this->get(route('login'))->assertOk();
        $this->assertStringContainsString('no-store', $loginPage->headers->get('Cache-Control'));

        Producto::create([
            'nombre' => 'Inventario ajustado',
            'marca' => 'Marca',
            'precio' => 100,
            'stock' => 0,
            'stock_reservado' => 1,
        ]);

        $this->post(route('login'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('stockAgotado', 1);
    }

    public function test_public_catalog_renders_each_product_image_in_a_carousel(): void
    {
        $product = $this->product();
        $product->imagenes()->create(['ruta' => 'productos/primera.jpg', 'orden' => 0]);
        $product->imagenes()->create(['ruta' => 'productos/segunda.jpg', 'orden' => 1]);

        $this->get(route('public.productos'))
            ->assertOk()
            ->assertSee('producto-imagenes-'.$product->id)
            ->assertSee('productos/primera.jpg')
            ->assertSee('productos/segunda.jpg');
    }

    public function test_public_product_purchase_modal_displays_the_configured_yape_qr(): void
    {
        $product = $this->product();
        app(InventoryService::class)->registerEntry($product->id, 1, 50, ['PURCHASE-CTA-1']);
        $qrPath = config('company.yape_qr_image');

        $this->assertFileExists(public_path($qrPath));

        $this->get(route('public.productos.show', $product))
            ->assertOk()
            ->assertSee('modalCompra')
            ->assertSee(asset($qrPath))
            ->assertSee(route('login', [
                'redirect' => route('public.productos.show', [
                    'producto' => $product,
                    'intent' => 'buy',
                ], false),
            ]), false);
    }

    public function test_customer_returned_to_purchase_intent_sees_the_purchase_modal_open(): void
    {
        Role::firstOrCreate(['name' => 'cliente', 'guard_name' => 'web']);
        $customer = User::create([
            'name' => 'Cliente de compra',
            'email' => 'purchase-intent@example.test',
            'password' => bcrypt('password'),
        ]);
        $customer->assignRole('cliente');
        Cliente::create([
            'user_id' => $customer->id,
            'nombre' => 'Cliente',
            'apellido_paterno' => 'Compra',
        ]);
        $product = $this->product();
        app(InventoryService::class)->registerEntry($product->id, 1, 50, ['PURCHASE-INTENT-1']);

        $this->actingAs($customer)
            ->get(route('public.productos.show', ['producto' => $product, 'intent' => 'buy']))
            ->assertOk()
            ->assertSee("window.jQuery('#modalCompra').modal('show')", false);
    }
}
