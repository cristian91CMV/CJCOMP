<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Producto;
use Illuminate\Support\Facades\Storage;

class ProductoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Storage::disk('public')->makeDirectory('productos');

        $productos = [
            [
                'ilustracion' => 'laptop',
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
            ],
            [
                'ilustracion' => 'laptop-gaming',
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
            ],
            [
                'ilustracion' => 'mouse',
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
            ],
            [
                'ilustracion' => 'keyboard',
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
            ],
            [
                'ilustracion' => 'hdmi',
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
            ],
            [
                'ilustracion' => 'monitor',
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
            ],
        ];

        foreach ($productos as $productoData) {
            $ilustracion = $productoData['ilustracion'];
            unset($productoData['ilustracion']);

            $producto = Producto::firstOrCreate(
                ['sku' => $productoData['sku']],
                $productoData
            );
            $ruta = 'productos/' . $producto->sku . '.svg';

            if (! Storage::disk('public')->put($ruta, $this->crearIlustracion($ilustracion, $producto->nombre))) {
                throw new \RuntimeException("No se pudo guardar la imagen para {$producto->sku}.");
            }

            $producto->imagenes()->updateOrCreate(
                ['orden' => 0],
                ['ruta' => $ruta]
            );
        }

        $this->command->info('✓ Seeder completado: Productos de Hardware con lógica de inventario profesional creados.');
    }

    private function crearIlustracion(string $tipo, string $nombre): string
    {
        $figura = match ($tipo) {
            'laptop' => <<<'SVG'
                <g>
                    <rect x="170" y="64" width="300" height="210" rx="14" fill="#111c33" stroke="#a9c8e8" stroke-width="8"/>
                    <rect x="184" y="78" width="272" height="182" rx="5" fill="url(#screen)"/>
                    <path d="M155 278h330l34 26q5 10-10 10H132q-15 0-10-10z" fill="#b9c8dc"/>
                    <path d="M267 281h106l10 12H257z" fill="#778ba8"/>
                    <circle cx="320" cy="169" r="37" fill="#e8f7ff" opacity=".92"/>
                    <path d="M306 169h28m-14-14v28" stroke="#18b9dd" stroke-width="7" stroke-linecap="round"/>
                </g>
                SVG,
            'laptop-gaming' => <<<'SVG'
                <g>
                    <rect x="164" y="58" width="312" height="218" rx="15" fill="#101526" stroke="#55d8e8" stroke-width="8"/>
                    <rect x="180" y="74" width="280" height="188" rx="6" fill="url(#screen)"/>
                    <path d="M190 222 272 136l48 50 43-66 86 102z" fill="#563b9d" opacity=".84"/>
                    <path d="m180 236 72-68 53 55 45-42 110 78H180z" fill="#12bed3" opacity=".65"/>
                    <path d="M146 280h348l28 24q5 10-11 10H128q-16 0-11-10z" fill="#9aabc4"/>
                    <path d="M259 283h123v8H259z" fill="#24d7e5"/>
                    <path d="M162 298h314" stroke="#a327eb" stroke-width="4" stroke-linecap="round"/>
                </g>
                SVG,
            'mouse' => <<<'SVG'
                <g transform="rotate(-12 320 184)">
                    <path d="M320 68c-75 0-122 49-122 121v63c0 72 48 113 122 113s122-41 122-113v-63c0-72-47-121-122-121z" fill="#17243b" stroke="#a8c8e9" stroke-width="8"/>
                    <path d="M320 72v117m-119-4h238" fill="none" stroke="#6f88a8" stroke-width="6"/>
                    <rect x="307" y="112" width="26" height="54" rx="13" fill="#30c6e6"/>
                    <path d="M211 205h91v33h-91zm127 0h91v33h-91z" fill="#253653"/>
                    <path d="M252 313c25 13 111 13 136 0" fill="none" stroke="#17c7e4" stroke-width="7" stroke-linecap="round"/>
                </g>
                SVG,
            'keyboard' => <<<'SVG'
                <g transform="rotate(-4 320 190)">
                    <rect x="112" y="108" width="416" height="180" rx="22" fill="#111b30" stroke="#a9c8e8" stroke-width="8"/>
                    <rect x="128" y="124" width="384" height="148" rx="12" fill="#192944"/>
                    <path d="M146 157h348M146 194h348M146 231h348" stroke="#263c5c" stroke-width="27" stroke-dasharray="24 9" stroke-linecap="round"/>
                    <path d="M265 249h111" stroke="#9c38f5" stroke-width="8" stroke-linecap="round"/>
                    <path d="M149 157h10m28 0h10m28 0h10m28 0h10m28 0h10m28 0h10m28 0h10m28 0h10m28 0h10M149 194h10m28 0h10m28 0h10m28 0h10m28 0h10m28 0h10m28 0h10m28 0h10m28 0h10M149 231h10m28 0h10m28 0h10m28 0h10m28 0h10m28 0h10m28 0h10m28 0h10m28 0h10" stroke="#50d7e9" stroke-width="4" stroke-linecap="round"/>
                </g>
                SVG,
            'hdmi' => <<<'SVG'
                <g>
                    <path d="M160 222c45-99 105-111 160-37s114 75 160-15" fill="none" stroke="#121b2d" stroke-width="28" stroke-linecap="round"/>
                    <path d="M160 222c45-99 105-111 160-37s114 75 160-15" fill="none" stroke="#56c6de" stroke-width="5" stroke-linecap="round"/>
                    <g transform="translate(105 195) rotate(25)">
                        <rect width="80" height="54" rx="8" fill="#d4e0eb"/>
                        <path d="M65 10h28v34H65z" fill="#a5b6c8"/>
                        <path d="M77 17h7v20h-7z" fill="#26354b"/>
                    </g>
                    <g transform="translate(445 143) rotate(-25)">
                        <rect width="80" height="54" rx="8" fill="#d4e0eb"/>
                        <path d="M-13 10h28v34h-28z" fill="#a5b6c8"/>
                        <path d="M-8 17h7v20h-7z" fill="#26354b"/>
                    </g>
                </g>
                SVG,
            'monitor' => <<<'SVG'
                <g>
                    <path d="M150 82q0-16 18-16h304q18 0 18 18v185q0 18-18 18H168q-18 0-18-18z" fill="#111a2e" stroke="#a8c7e7" stroke-width="8"/>
                    <path d="M169 85h302v166H169z" fill="url(#screen)"/>
                    <path d="M170 232q80-118 151-42t150-58v119H170z" fill="#6244a7" opacity=".82"/>
                    <path d="m170 228 88-71 66 62 65-48 83 62v18H170z" fill="#17bed1" opacity=".74"/>
                    <path d="M288 304h64v31h-64z" fill="#a8b8cf"/>
                    <path d="M255 338h130q12 0 12 10H243q0-10 12-10z" fill="#d2deea"/>
                    <path d="M310 281h20" stroke="#31c9df" stroke-width="6" stroke-linecap="round"/>
                </g>
                SVG,
            default => throw new \InvalidArgumentException("Ilustración desconocida: {$tipo}."),
        };

        $nombreSeguro = htmlspecialchars($nombre, ENT_QUOTES | ENT_XML1, 'UTF-8');

        return <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 420" role="img" aria-label="{$nombreSeguro}">
                <defs>
                    <linearGradient id="background" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0" stop-color="#101a2d"/>
                        <stop offset="1" stop-color="#202d49"/>
                    </linearGradient>
                    <linearGradient id="screen" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0" stop-color="#123d61"/>
                        <stop offset="1" stop-color="#1cc3d8"/>
                    </linearGradient>
                    <radialGradient id="glow">
                        <stop offset="0" stop-color="#21d0e5" stop-opacity=".28"/>
                        <stop offset="1" stop-color="#21d0e5" stop-opacity="0"/>
                    </radialGradient>
                </defs>
                <rect width="640" height="420" rx="28" fill="url(#background)"/>
                <circle cx="320" cy="182" r="206" fill="url(#glow)"/>
                <path d="M48 350h544" stroke="#60718c" stroke-opacity=".42"/>
                {$figura}
                <text x="320" y="385" text-anchor="middle" textLength="500" lengthAdjust="spacingAndGlyphs"
                    fill="#eaf5ff" font-family="Arial, sans-serif" font-size="21" font-weight="600">{$nombreSeguro}</text>
            </svg>
            SVG;
    }
}