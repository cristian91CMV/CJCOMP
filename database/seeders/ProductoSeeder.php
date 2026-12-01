<?php

namespace Database\Seeders;

use App\Models\Producto;
use App\Models\ProductoImagen;
use App\Services\InventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ProductoSeeder extends Seeder
{
    private const IMAGE_DIRECTORY = 'productos/prueba';

    public function run(InventoryService $inventoryService): void
    {
        $products = $this->products();
        $disk = Storage::disk('public');
        $imageContents = [];

        // Validate all bundled assets before touching the database or storage disk.
        foreach ($products as $product) {
            $assetPath = database_path('seeders/assets/productos/'.$product['imagen']);
            $contents = @file_get_contents($assetPath);
            $imageInfo = $contents === false ? false : @getimagesizefromstring($contents);

            if (
                $contents === false
                || ($imageInfo['mime'] ?? null) !== 'image/png'
                || substr($contents, 0, 8) !== "\x89PNG\r\n\x1a\n"
            ) {
                throw new RuntimeException("El recurso {$product['imagen']} no es un PNG válido.");
            }

            $imageContents[$product['imagen']] = $contents;
        }

        $newlyStoredImages = [];

        try {
            $disk->makeDirectory(self::IMAGE_DIRECTORY);

            foreach ($imageContents as $filename => $contents) {
                $path = self::IMAGE_DIRECTORY.'/'.$filename;

                if ($disk->exists($path)) {
                    $existingContents = $disk->get($path);

                    if (! hash_equals(hash('sha256', $contents), hash('sha256', $existingContents))) {
                        throw new RuntimeException("La imagen existente {$path} no coincide con el recurso del seeder.");
                    }

                    continue;
                }

                if (! $disk->put($path, $contents)) {
                    throw new RuntimeException("No se pudo almacenar la imagen {$path}.");
                }

                $newlyStoredImages[] = $path;
            }

            $createdProducts = DB::transaction(function () use ($products, $inventoryService): int {
                $created = 0;

                foreach ($products as $data) {
                    $product = Producto::query()->firstOrCreate(
                        [
                            'nombre' => $data['nombre'],
                            'marca' => $data['marca'],
                        ],
                        [
                            'precio' => $data['precio'],
                            'stock' => 0,
                            'stock_reservado' => 0,
                        ]
                    );

                    $imagePath = self::IMAGE_DIRECTORY.'/'.$data['imagen'];

                    // Keep an existing gallery intact; products without a gallery receive this image.
                    if (! $product->imagenes()->exists()) {
                        $product->imagenes()->create([
                            'ruta' => $imagePath,
                            'orden' => 0,
                        ]);
                    }

                    if ($product->wasRecentlyCreated) {
                        $serialNumbers = [];
                        for ($unit = 1; $unit <= $data['stock']; $unit++) {
                            $serialNumbers[] = sprintf('CJCOMP-TST-P%d-%04d', $product->id, $unit);
                        }

                        // This service updates stock and records serialized units and the Kardex entry.
                        $inventoryService->registerEntry(
                            $product->id,
                            $data['stock'],
                            null,
                            $serialNumbers
                        );

                        $created++;
                    }
                }

                return $created;
            });
        } catch (Throwable $exception) {
            foreach ($newlyStoredImages as $path) {
                try {
                    if (! ProductoImagen::query()->where('ruta', $path)->exists() && ! $disk->delete($path)) {
                        Log::warning('No se pudo limpiar un PNG no asociado tras fallar ProductoSeeder.', ['ruta' => $path]);
                    }
                } catch (Throwable $cleanupException) {
                    Log::warning('Falló la limpieza de un PNG tras fallar ProductoSeeder.', [
                        'ruta' => $path,
                        'error' => $cleanupException->getMessage(),
                    ]);
                }
            }

            throw $exception;
        }

        $this->command?->info("ProductoSeeder: {$createdProducts} productos nuevos; los existentes se conservaron.");
    }

    /**
     * @return array<int, array{nombre: string, marca: string, precio: float, stock: int, imagen: string}>
     */
    private function products(): array
    {
        return [
            ['nombre' => 'Laptop IdeaPad Slim 3', 'marca' => 'Lenovo', 'precio' => 4500.00, 'stock' => 5, 'imagen' => 'laptop-ideapad-slim-3.png'],
            ['nombre' => 'Laptop Aspire 5', 'marca' => 'Acer', 'precio' => 5200.00, 'stock' => 4, 'imagen' => 'laptop-aspire-5.png'],
            ['nombre' => 'Monitor de 24 pulgadas', 'marca' => 'Samsung', 'precio' => 1250.00, 'stock' => 8, 'imagen' => 'monitor-samsung-24.png'],
            ['nombre' => 'Procesador Ryzen 5 5600G', 'marca' => 'AMD', 'precio' => 1150.00, 'stock' => 6, 'imagen' => 'cpu-ryzen-5-5600g.png'],
            ['nombre' => 'Procesador Core i5-12400', 'marca' => 'Intel', 'precio' => 1650.00, 'stock' => 5, 'imagen' => 'cpu-core-i5-12400.png'],
            ['nombre' => 'Memoria RAM DDR4 8 GB', 'marca' => 'Kingston', 'precio' => 250.00, 'stock' => 15, 'imagen' => 'ram-kingston-ddr4-8gb.png'],
            ['nombre' => 'Memoria RAM DDR4 16 GB', 'marca' => 'Corsair', 'precio' => 480.00, 'stock' => 10, 'imagen' => 'ram-corsair-ddr4-16gb.png'],
            ['nombre' => 'SSD SATA 480 GB', 'marca' => 'Kingston', 'precio' => 350.00, 'stock' => 12, 'imagen' => 'ssd-kingston-a400-480gb.png'],
            ['nombre' => 'SSD NVMe 1 TB', 'marca' => 'Western Digital', 'precio' => 750.00, 'stock' => 8, 'imagen' => 'ssd-wd-sn770-1tb.png'],
            ['nombre' => 'Disco duro 1 TB', 'marca' => 'Seagate', 'precio' => 420.00, 'stock' => 7, 'imagen' => 'hdd-seagate-1tb.png'],
            ['nombre' => 'Teclado mecánico K552', 'marca' => 'Redragon', 'precio' => 380.00, 'stock' => 10, 'imagen' => 'keyboard-redragon-k552.png'],
            ['nombre' => 'Mouse inalámbrico M185', 'marca' => 'Logitech', 'precio' => 120.00, 'stock' => 20, 'imagen' => 'mouse-logitech-m185.png'],
            ['nombre' => 'Fuente de poder 650 W', 'marca' => 'Corsair', 'precio' => 650.00, 'stock' => 6, 'imagen' => 'psu-corsair-cv650.png'],
            ['nombre' => 'Tarjeta gráfica RTX 4060', 'marca' => 'ASUS', 'precio' => 3500.00, 'stock' => 3, 'imagen' => 'gpu-asus-rtx-4060.png'],
            ['nombre' => 'Placa madre B550M', 'marca' => 'Gigabyte', 'precio' => 1100.00, 'stock' => 5, 'imagen' => 'motherboard-gigabyte-b550m.png'],
        ];
    }
}
