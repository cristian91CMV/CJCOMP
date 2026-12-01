<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\DetalleCompra;
use App\Models\Kardex;
use App\Models\Producto;
use App\Models\ProductoItem;
use App\Models\User;
use Database\Seeders\CompraProveedorSeeder;
use Database\Seeders\ProductoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CompraProveedorSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_purchase_seeder_creates_complete_inventory_entries_once(): void
    {
        Storage::fake('public');

        $adminRole = Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $admin = User::create([
            'name' => 'Administrador de prueba',
            'email' => 'purchase-seeder-admin@example.test',
            'password' => bcrypt('password'),
        ]);
        $admin->assignRole($adminRole);

        $this->artisan('db:seed', ['--class' => ProductoSeeder::class])
            ->assertExitCode(0);

        $stockBeforePurchases = (int) Producto::query()->sum('stock');
        $itemsBeforePurchases = ProductoItem::query()->count();

        $this->artisan('db:seed', ['--class' => CompraProveedorSeeder::class])
            ->assertExitCode(0);

        $stockAfterPurchases = (int) Producto::query()->sum('stock');
        $itemsAfterPurchases = ProductoItem::query()->count();

        $this->assertSame(3, Compra::query()->where('estado', 'confirmada')->count());
        $this->assertSame(15, DetalleCompra::query()->count());
        $this->assertSame(15, Kardex::query()->whereNotNull('compra_id')->count());
        $this->assertSame(62, $stockAfterPurchases - $stockBeforePurchases);
        $this->assertSame(62, $itemsAfterPurchases - $itemsBeforePurchases);
        $this->assertDatabaseHas('compras', [
            'comprobante' => 'DEMO-COMPRA-001',
            'razon_social' => 'Proveedor Demo Andes',
            'estado' => 'confirmada',
        ]);

        $this->artisan('db:seed', ['--class' => CompraProveedorSeeder::class])
            ->assertExitCode(0);

        $this->assertSame(3, Compra::query()->where('estado', 'confirmada')->count());
        $this->assertSame(15, DetalleCompra::query()->count());
        $this->assertSame(15, Kardex::query()->whereNotNull('compra_id')->count());
        $this->assertSame($stockAfterPurchases, (int) Producto::query()->sum('stock'));
        $this->assertSame($itemsAfterPurchases, ProductoItem::query()->count());
    }
}
