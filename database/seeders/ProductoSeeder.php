<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Producto; // Asegúrate de que el modelo se llame Producto o Product
use Illuminate\Support\Facades\Storage;

class ProductoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Asegurar que existe el directorio para imágenes
        Storage::disk('public')->makeDirectory('productos');

        $productos = [
            [
                'sku' => 'LAP-DELL-XPS13-001',
                'nombre' => 'Laptop Dell XPS 13',
                'modelo' => 'XPS 9315',
                'marca' => 'Dell',
                'descripcion' => 'Intel Core i7, 16GB RAM, 512GB SSD. Pantalla InfinityEdge 13.4". Ultra portátil.',
                'precio' => 1299.99,
                'costo_pmp' => 1050.00, // Costo de adquisición promedio
                'stock_fisico' => 5,
                'stock_reservado' => 1, // Una unidad ya apalabrada/apartada
                'stock_seguridad' => 2,
                'punto_reorden' => 3,
                'categoria_abc' => 'A', // Producto de alto valor
                'imagen' => null
            ],
            [
                'sku' => 'LAP-HP-VICTUS-15',
                'nombre' => 'Laptop Gaming HP Victus 15',
                'modelo' => '15-fa0000',
                'marca' => 'HP',
                'descripcion' => 'Intel i5-12450H, NVIDIA RTX 3050, 8GB RAM, 512GB SSD.',
                'precio' => 850.00,
                'costo_pmp' => 680.00,
                'stock_fisico' => 8,
                'stock_reservado' => 0,
                'stock_seguridad' => 3,
                'punto_reorden' => 4,
                'categoria_abc' => 'A',
                'imagen' => null
            ],
            [
                'sku' => 'PER-LOGI-G502-HERO',
                'nombre' => 'Mouse Logitech G502 Hero',
                'modelo' => 'G502 Hero High Performance',
                'marca' => 'Logitech',
                'descripcion' => 'Sensor 25K, 11 botones programables, Pesos ajustables.',
                'precio' => 59.99,
                'costo_pmp' => 35.00,
                'stock_fisico' => 25,
                'stock_reservado' => 5,
                'stock_seguridad' => 10,
                'punto_reorden' => 15,
                'categoria_abc' => 'B', // Rotación media
                'imagen' => null
            ],
            [
                'sku' => 'PER-RAZ-BLW-V3',
                'nombre' => 'Teclado Razer BlackWidow V3',
                'modelo' => 'Green Switch Edition',
                'marca' => 'Razer',
                'descripcion' => 'Teclado mecánico, Switches verdes (clicky), Iluminación Chroma RGB.',
                'precio' => 110.00,
                'costo_pmp' => 75.00,
                'stock_fisico' => 12,
                'stock_reservado' => 2,
                'stock_seguridad' => 5,
                'punto_reorden' => 7,
                'categoria_abc' => 'B',
                'imagen' => null
            ],
            [
                'sku' => 'ACC-HDMI-21-3M',
                'nombre' => 'Cable HDMI 2.1 - 3 Metros',
                'modelo' => 'Ultra High Speed 8K',
                'marca' => 'Genérico',
                'descripcion' => 'Soporta 8K@60Hz y 4K@120Hz. Conectores chapados en oro.',
                'precio' => 15.00,
                'costo_pmp' => 4.50,
                'stock_fisico' => 50,
                'stock_reservado' => 0,
                'stock_seguridad' => 15,
                'punto_reorden' => 20,
                'categoria_abc' => 'C', // Volumen alto, bajo valor
                'imagen' => null
            ],
            [
                'sku' => 'MON-SAMSUNG-ODYSSEY-G5',
                'nombre' => 'Monitor Samsung Odyssey G5',
                'modelo' => 'LC27G55TQWNXZA',
                'marca' => 'Samsung',
                'descripcion' => '27 Pulgadas curvo, 144Hz, 1ms, WQHD (2K).',
                'precio' => 320.00,
                'costo_pmp' => 260.00,
                'stock_fisico' => 6,
                'stock_reservado' => 2,
                'stock_seguridad' => 2,
                'punto_reorden' => 3,
                'categoria_abc' => 'B',
                'imagen' => null
            ],
        ];

        foreach ($productos as $productoData) {
            Producto::create($productoData);
        }

        $this->command->info('✓ Seeder completado: Productos de Hardware con lógica de inventario profesional creados.');
    }
}