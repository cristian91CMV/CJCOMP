<?php

namespace Database\Seeders;

use App\Models\Compra;
use App\Models\Kardex;
use App\Models\Producto;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CompraProveedorSeeder extends Seeder
{
    private const SEED_MARKER = '[CJCOMP-DEMO-PROVEEDOR-V1]';

    public function run(InventoryService $inventoryService): void
    {
        $admin = User::role('admin')->orderBy('id')->first();
        if ($admin === null) {
            throw new RuntimeException('No existe un usuario administrador. Ejecute RoleSeeder y AdminSeeder primero.');
        }

        $purchases = $this->purchases();
        $products = Producto::query()
            ->get()
            ->keyBy(fn (Producto $product): string => $this->productKey($product->marca, $product->nombre));

        $missingProducts = [];
        foreach ($purchases as $purchase) {
            foreach ($purchase['products'] as $line) {
                if (! $products->has($this->productKey($line['brand'], $line['name']))) {
                    $missingProducts[] = "{$line['brand']} {$line['name']}";
                }
            }
        }

        if ($missingProducts !== []) {
            throw new RuntimeException(
                'Faltan productos del ProductoSeeder: '.implode(', ', array_unique($missingProducts))
                .'. Ejecute ProductoSeeder antes de CompraProveedorSeeder.'
            );
        }

        $created = DB::transaction(function () use ($admin, $inventoryService, $products, $purchases): int {
            $created = 0;

            foreach ($purchases as $purchaseIndex => $purchaseData) {
                $reference = sprintf('DEMO-COMPRA-%03d', $purchaseIndex + 1);
                $existingPurchase = Compra::query()
                    ->where('comprobante', $reference)
                    ->first();

                if ($existingPurchase !== null) {
                    $this->assertSeededPurchaseIsComplete($existingPurchase, $purchaseData, $products);
                    continue;
                }

                $purchase = Compra::create([
                    'user_id' => $admin->id,
                    'razon_social' => $purchaseData['supplier'],
                    'nit' => $purchaseData['nit'],
                    'comprobante' => $reference,
                    'fecha' => now()->subDays($purchaseData['days_ago'])->setTime(10, 0),
                    'estado' => 'borrador',
                    'observaciones' => self::SEED_MARKER.' Compra ficticia para pruebas; no representa una operacion real.',
                ]);

                foreach ($purchaseData['products'] as $line) {
                    $product = $products->get($this->productKey($line['brand'], $line['name']));
                    $unitCost = round((float) $product->precio * 0.72, 4);
                    $serials = [];

                    for ($unit = 1; $unit <= $line['quantity']; $unit++) {
                        $serials[] = sprintf(
                            'CJCOMP-DEMO-C%02d-P%d-%03d',
                            $purchaseIndex + 1,
                            $product->id,
                            $unit
                        );
                    }

                    $inventoryService->registerEntry(
                        $product->id,
                        $line['quantity'],
                        $unitCost,
                        $serials,
                        $purchase->id
                    );
                }

                $created++;
            }

            return $created;
        });

        $this->command?->info("CompraProveedorSeeder: {$created} compras nuevas; las existentes se conservaron.");
    }

    private function assertSeededPurchaseIsComplete(
        Compra $purchase,
        array $purchaseData,
        Collection $products
    ): void {
        $details = $purchase->detalles()->get()->keyBy('producto_id');
        $valid = $purchase->observaciones !== null
            && str_starts_with($purchase->observaciones, self::SEED_MARKER)
            && $purchase->estado === 'confirmada'
            && $details->count() === count($purchaseData['products']);

        foreach ($purchaseData['products'] as $line) {
            $product = $products->get($this->productKey($line['brand'], $line['name']));
            $detail = $details->get($product->id);
            $expectedCost = round((float) $product->precio * 0.72, 4);

            $valid = $valid
                && $detail !== null
                && (int) $detail->cantidad_compra === $line['quantity']
                && abs((float) $detail->costo_compra - $expectedCost) < 0.0001;
        }

        $movementCount = Kardex::query()
            ->where('compra_id', $purchase->id)
            ->where('tipo_movimiento', 'entrada')
            ->count();

        if (! $valid || $movementCount !== count($purchaseData['products'])) {
            throw new RuntimeException(
                "La compra {$purchase->comprobante} existe, pero no coincide con los datos completos del seeder."
            );
        }
    }

    private function productKey(string $brand, string $name): string
    {
        return $brand.'|'.$name;
    }

    /**
     * @return array<int, array{supplier: string, nit: string, days_ago: int, products: array<int, array{brand: string, name: string, quantity: int}>}>
     */
    private function purchases(): array
    {
        return [
            [
                'supplier' => 'Proveedor Demo Andes',
                'nit' => 'DEMO-990000001',
                'days_ago' => 28,
                'products' => [
                    ['brand' => 'Lenovo', 'name' => 'Laptop IdeaPad Slim 3', 'quantity' => 2],
                    ['brand' => 'Acer', 'name' => 'Laptop Aspire 5', 'quantity' => 2],
                    ['brand' => 'Samsung', 'name' => 'Monitor de 24 pulgadas', 'quantity' => 3],
                    ['brand' => 'AMD', 'name' => 'Procesador Ryzen 5 5600G', 'quantity' => 3],
                    ['brand' => 'Intel', 'name' => 'Procesador Core i5-12400', 'quantity' => 2],
                ],
            ],
            [
                'supplier' => 'Proveedor Demo Central',
                'nit' => 'DEMO-990000002',
                'days_ago' => 14,
                'products' => [
                    ['brand' => 'Kingston', 'name' => 'Memoria RAM DDR4 8 GB', 'quantity' => 10],
                    ['brand' => 'Corsair', 'name' => 'Memoria RAM DDR4 16 GB', 'quantity' => 6],
                    ['brand' => 'Kingston', 'name' => 'SSD SATA 480 GB', 'quantity' => 6],
                    ['brand' => 'Western Digital', 'name' => 'SSD NVMe 1 TB', 'quantity' => 4],
                    ['brand' => 'Seagate', 'name' => 'Disco duro 1 TB', 'quantity' => 4],
                ],
            ],
            [
                'supplier' => 'Proveedor Demo Sur',
                'nit' => 'DEMO-990000003',
                'days_ago' => 5,
                'products' => [
                    ['brand' => 'Redragon', 'name' => 'Teclado mecánico K552', 'quantity' => 4],
                    ['brand' => 'Logitech', 'name' => 'Mouse inalámbrico M185', 'quantity' => 8],
                    ['brand' => 'Corsair', 'name' => 'Fuente de poder 650 W', 'quantity' => 3],
                    ['brand' => 'ASUS', 'name' => 'Tarjeta gráfica RTX 4060', 'quantity' => 2],
                    ['brand' => 'Gigabyte', 'name' => 'Placa madre B550M', 'quantity' => 3],
                ],
            ],
        ];
    }
}
