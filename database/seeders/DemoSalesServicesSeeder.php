<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Comprobante;
use App\Models\DetalleVenta;
use App\Models\HistorialServicio;
use App\Models\HistorialVenta;
use App\Models\Kardex;
use App\Models\Producto;
use App\Models\ProductoItem;
use App\Models\Servicio;
use App\Models\User;
use App\Models\Venta;
use App\Services\InventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class DemoSalesServicesSeeder extends Seeder
{
    private const ONLINE_PURCHASES_PER_CLIENT = 5;

    private const IN_PERSON_SALES = 5;

    private const DEMO_PROOF_DIRECTORY = 'comprobantes/demo';

    /**
     * @var array<int, array{name: string, status: string}>
     */
    private const SERVICES = [
        ['name' => 'Mantenimiento de equipo de escritorio', 'status' => 'finalizado'],
        ['name' => 'Diagnóstico de laptop', 'status' => 'finalizado'],
        ['name' => 'Revisión de sistema operativo', 'status' => 'completado'],
        ['name' => 'Instalación de memoria RAM', 'status' => 'completado'],
        ['name' => 'Evaluación de equipo', 'status' => 'en_progreso'],
    ];

    public function run(InventoryService $inventoryService): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Las ventas y servicios demo solo pueden crearse en local o testing.');
        }

        $admin = User::role('admin')->orderBy('id')->first();
        if ($admin === null) {
            throw new RuntimeException('Ejecute RoleSeeder y AdminSeeder antes de DemoSalesServicesSeeder.');
        }

        $technicians = User::role('tecnico')
            ->whereIn('email', $this->technicianEmails())
            ->orderBy('email')
            ->get();
        if ($technicians->count() !== 5) {
            throw new RuntimeException('Ejecute TechnicianSeeder antes de DemoSalesServicesSeeder.');
        }

        $customers = User::role('cliente')
            ->whereIn('email', $this->customerEmails())
            ->with(['cliente.datosFiscales'])
            ->orderBy('username')
            ->get()
            ->map(function (User $user): ?Cliente {
                if ($user->cliente === null) {
                    return null;
                }

                return $user->cliente->setRelation('user', $user);
            })
            ->filter()
            ->values();
        if ($customers->count() !== 10) {
            throw new RuntimeException('Ejecute DemoClientSeeder antes de DemoSalesServicesSeeder.');
        }

        $onlineSales = $this->onlineSaleTargets($customers);
        $inPersonSales = $this->inPersonSaleTargets($customers, $technicians);
        $missingSales = 0;

        foreach ($onlineSales as $target) {
            $existing = Venta::query()->where('observaciones', $target['marker'])->first();
            if ($existing === null) {
                $missingSales++;
                continue;
            }

            $this->assertOnlineSaleIsComplete($existing, $target);
        }

        foreach ($inPersonSales as $target) {
            $existing = Venta::query()->where('observaciones', $target['marker'])->first();
            if ($existing === null) {
                $missingSales++;
                continue;
            }

            $this->assertInPersonSaleIsComplete($existing, $target);
        }

        $this->assertAvailableInventory($missingSales);

        $previousUser = Auth::user();
        $createdSales = 0;
        try {
            foreach ($onlineSales as $target) {
                if (Venta::query()->where('observaciones', $target['marker'])->exists()) {
                    continue;
                }

                $this->createOnlineSale($target, $admin, $inventoryService);
                $createdSales++;
            }

            foreach ($inPersonSales as $target) {
                if (Venta::query()->where('observaciones', $target['marker'])->exists()) {
                    continue;
                }

                $this->createInPersonSale($target, $inventoryService);
                $createdSales++;
            }

            $createdServices = $this->seedServices($customers, $technicians, $admin);
        } finally {
            if ($previousUser !== null) {
                Auth::login($previousUser);
            } else {
                Auth::logout();
            }
        }

        $this->command?->info(
            "DemoSalesServicesSeeder: {$createdSales} ventas nuevas y {$createdServices} servicios nuevos; "
            .'cada cliente demo cuenta con cinco compras en línea.'
        );
    }

    /**
     * @param  array{marker: string, client: Cliente, client_number: int, purchase_number: int, proof_state: string}  $target
     */
    private function createOnlineSale(array $target, User $admin, InventoryService $inventoryService): void
    {
        $proofPath = self::DEMO_PROOF_DIRECTORY.'/'.strtolower(trim($target['marker'], '[]')).'.pdf.enc';
        $proofFileCreated = false;

        try {
            DB::transaction(function () use ($target, $admin, $inventoryService, $proofPath, &$proofFileCreated): void {
                $client = $target['client'];
                $clientUser = $client->user;
                if ($clientUser === null) {
                    throw new RuntimeException("El cliente demo {$target['marker']} no tiene una cuenta de acceso.");
                }

                [$product, $unitCost] = $this->nextAvailableProduct();
                $sale = Venta::create([
                    'user_id' => $clientUser->id,
                    'cliente_id' => $client->id,
                    'metodo_pago' => 'Yape',
                    'fecha' => now()->subDays($target['purchase_number']),
                    'estado' => 'borrador',
                    'observaciones' => $target['marker'],
                ]);

                DetalleVenta::create([
                    'venta_id' => $sale->id,
                    'producto_id' => $product->id,
                    'descripcion' => $product->nombre,
                    'cantidad' => 1,
                    'precio_unitario' => $product->precio,
                    'costo_unitario' => $unitCost,
                ]);
                $sale->datosFiscales()->create([
                    'razon_social' => $client->datosFiscales?->razon_social
                        ?: trim($client->nombre.' '.$client->apellido_paterno),
                    'nit' => $client->datosFiscales?->nit ?: 'S/N',
                ]);

                Auth::login($clientUser);
                $reservation = $inventoryService->reserveProduct($product->id, $clientUser->id, $sale->id);
                HistorialVenta::create([
                    'venta_id' => $sale->id,
                    'id_usuario' => $clientUser->id,
                    'accion' => 'venta_creada',
                    'descripcion' => 'Compra demo creada y stock reservado.',
                ]);

                $proofFileCreated = $this->storeDemoProof($proofPath, $target['marker']);
                $proof = $sale->comprobantes()->create([
                    'imagen' => $proofPath,
                    'fecha_envio' => $sale->fecha,
                    'estado' => 'pendiente',
                ]);
                HistorialVenta::create([
                    'venta_id' => $sale->id,
                    'id_usuario' => $clientUser->id,
                    'accion' => 'comprobante_enviado',
                    'descripcion' => 'Comprobante demo enviado para revisión.',
                ]);

                Auth::login($admin);
                if ($target['proof_state'] === 'aprobado') {
                    $inventoryService->confirmSale($reservation->id, [], $sale->id);
                    $proof->update(['estado' => 'aprobado']);
                    HistorialVenta::create([
                        'venta_id' => $sale->id,
                        'id_usuario' => $admin->id,
                        'accion' => 'comprobante_aprobado',
                        'descripcion' => 'Comprobante demo aprobado.',
                    ]);
                } else {
                    $reason = 'Comprobante de prueba rechazado para mostrar el flujo de revisión.';
                    $proof->update([
                        'estado' => 'rechazado',
                        'motivo_rechazo' => $reason,
                    ]);
                    HistorialVenta::create([
                        'venta_id' => $sale->id,
                        'id_usuario' => $admin->id,
                        'accion' => 'comprobante_rechazado',
                        'descripcion' => $reason,
                    ]);
                }
            });
        } catch (Throwable $exception) {
            if (
                $proofFileCreated
                && ! Comprobante::query()->where('imagen', $proofPath)->exists()
                && ! Storage::disk('local')->delete($proofPath)
            ) {
                Log::warning('No se pudo limpiar un PDF demo después de fallar la creación de la venta.', [
                    'path' => $proofPath,
                ]);
            }

            throw $exception;
        }
    }

    /**
     * @param  array{marker: string, client: ?Cliente, technician: User, payment_method: string, sale_number: int}  $target
     */
    private function createInPersonSale(array $target, InventoryService $inventoryService): void
    {
        $technician = $target['technician'];
        $client = $target['client'];

        DB::transaction(function () use ($target, $inventoryService, $technician, $client): void {
            Auth::login($technician);
            [$product, $unitCost] = $this->nextAvailableProduct();

            $sale = Venta::create([
                'user_id' => $client?->user_id ?? $technician->id,
                'cliente_id' => $client?->id,
                'metodo_pago' => $target['payment_method'],
                'fecha' => now()->subDays($target['sale_number']),
                'estado' => 'borrador',
                'observaciones' => $target['marker'],
            ]);
            DetalleVenta::create([
                'venta_id' => $sale->id,
                'producto_id' => $product->id,
                'descripcion' => $product->nombre,
                'cantidad' => 1,
                'precio_unitario' => $product->precio,
                'costo_unitario' => $unitCost,
            ]);
            $sale->datosFiscales()->create([
                'razon_social' => $client?->datosFiscales?->razon_social
                    ?: ($client ? trim($client->nombre.' '.$client->apellido_paterno) : 'S/N'),
                'nit' => $client?->datosFiscales?->nit ?: 'S/N',
            ]);

            $reservation = $inventoryService->reserveProduct(
                $product->id,
                $client?->user_id ?? $technician->id,
                $sale->id
            );
            $inventoryService->confirmSale($reservation->id, [], $sale->id);
            HistorialVenta::create([
                'venta_id' => $sale->id,
                'id_usuario' => $technician->id,
                'accion' => 'venta_presencial_registrada',
                'descripcion' => 'Venta demo presencial registrada y confirmada por el técnico.',
            ]);
        });
    }

    /**
     * @param  Collection<int, Cliente>  $customers
     * @param  Collection<int, User>  $technicians
     */
    private function seedServices(Collection $customers, Collection $technicians, User $admin): int
    {
        $created = 0;

        foreach (self::SERVICES as $index => $serviceData) {
            $number = $index + 1;
            $marker = sprintf('[CJCOMP-DEMO-SERVICIO-%02d]', $number);
            $client = $customers[$index];
            $technician = $technicians[$index];
            $diagnosis = $marker.' Diagnóstico de demostración para el flujo técnico.';
            $service = Servicio::withTrashed()
                ->where('diagnostico_tecnico', $diagnosis)
                ->first();

            if ($service !== null) {
                if (
                    $service->trashed()
                    || $service->cliente_id !== $client->id
                    || $service->tecnico_id !== $technician->id
                    || $service->estado !== $serviceData['status']
                ) {
                    throw new RuntimeException("El servicio demo {$marker} existe con datos diferentes.");
                }

                continue;
            }

            $finished = in_array($serviceData['status'], ['completado', 'finalizado'], true);
            $service = Servicio::withoutEvents(fn () => Servicio::create([
                'nombre_servicio' => $serviceData['name'].' - Demo '.$number,
                'descripcion' => 'Servicio ficticio para probar los estados de atención técnica.',
                'diagnostico_tecnico' => $diagnosis,
                'observaciones_tecnicas' => 'Registro de prueba; no corresponde a una reparación real.',
                'estado' => $serviceData['status'],
                'fecha_agendada' => now()->subDays(7 - $number)->toDateString(),
                'fecha_estimada_entrega' => now()->addDays($finished ? -1 : 2)->toDateString(),
                'fecha_finalizacion' => $finished ? now()->subDays(1) : null,
                'costo_servicio' => 150 + (25 * $number),
                'cliente_id' => $client->id,
                'tecnico_id' => $technician->id,
            ]));

            HistorialServicio::create([
                'servicio_id' => $service->id,
                'cliente_id' => $client->id,
                'usuario_id' => $admin->id,
                'evento' => 'servicio_creado',
                'estado_nuevo' => 'pendiente',
                'descripcion' => 'Servicio demo registrado para pruebas.',
                'created_at' => $service->created_at,
            ]);
            HistorialServicio::create([
                'servicio_id' => $service->id,
                'cliente_id' => $client->id,
                'usuario_id' => $admin->id,
                'evento' => 'tecnico_asignado',
                'descripcion' => 'Servicio demo asignado a un técnico.',
                'created_at' => $service->created_at,
            ]);
            if ($serviceData['status'] !== 'pendiente') {
                HistorialServicio::create([
                    'servicio_id' => $service->id,
                    'cliente_id' => $client->id,
                    'usuario_id' => $technician->id,
                    'evento' => 'estado_cambiado',
                    'estado_anterior' => 'pendiente',
                    'estado_nuevo' => $serviceData['status'],
                    'descripcion' => 'Estado actualizado para la demostración.',
                    'created_at' => $service->updated_at,
                ]);
            }

            $created++;
        }

        return $created;
    }

    /**
     * @param  Collection<int, Cliente>  $customers
     * @return array<int, array{marker: string, client: Cliente, client_number: int, purchase_number: int, proof_state: string}>
     */
    private function onlineSaleTargets(Collection $customers): array
    {
        $targets = [];

        foreach ($customers as $clientIndex => $client) {
            for ($purchaseNumber = 1; $purchaseNumber <= self::ONLINE_PURCHASES_PER_CLIENT; $purchaseNumber++) {
                $clientNumber = $clientIndex + 1;
                $targets[] = [
                    'marker' => sprintf('[CJCOMP-DEMO-ONLINE-C%02d-P%02d]', $clientNumber, $purchaseNumber),
                    'client' => $client,
                    'client_number' => $clientNumber,
                    'purchase_number' => $purchaseNumber,
                    'proof_state' => $purchaseNumber === self::ONLINE_PURCHASES_PER_CLIENT
                        ? 'rechazado'
                        : 'aprobado',
                ];
            }
        }

        return $targets;
    }

    /**
     * @param  Collection<int, Cliente>  $customers
     * @param  Collection<int, User>  $technicians
     * @return array<int, array{marker: string, client: ?Cliente, technician: User, payment_method: string, sale_number: int}>
     */
    private function inPersonSaleTargets(Collection $customers, Collection $technicians): array
    {
        $targets = [];

        for ($number = 1; $number <= self::IN_PERSON_SALES; $number++) {
            $targets[] = [
                'marker' => sprintf('[CJCOMP-DEMO-PRESENCIAL-%02d]', $number),
                'client' => $number === self::IN_PERSON_SALES ? null : $customers[$number - 1],
                'technician' => $technicians[$number - 1],
                'payment_method' => $number % 2 === 0 ? 'QR' : 'Efectivo',
                'sale_number' => $number,
            ];
        }

        return $targets;
    }

    /**
     * @param  array{marker: string, client: Cliente, client_number: int, purchase_number: int, proof_state: string}  $target
     */
    private function assertOnlineSaleIsComplete(Venta $sale, array $target): void
    {
        $proof = $sale->comprobantes()->orderBy('id_comprobante')->first();
        $reservation = $sale->reservas()->first();
        $detail = $sale->detalles()->first();
        $expectedState = $target['proof_state'] === 'aprobado' ? 'confirmada' : 'borrador';
        $hasExpectedKardex = $detail !== null && Kardex::query()
            ->where('venta_id', $sale->id)
            ->where('producto_id', $detail->producto_id)
            ->where('tipo_movimiento', 'salida')
            ->exists();
        $hasDemoProofFile = $proof !== null && Storage::disk('local')->exists($proof->imagen);

        if (
            $sale->cliente_id !== $target['client']->id
            || $sale->estado !== $expectedState
            || $sale->metodo_pago !== 'Yape'
            || $detail === null
            || (int) $detail->cantidad !== 1
            || $sale->detalles()->count() !== 1
            || $proof === null
            || $proof->estado !== $target['proof_state']
            || ! $hasDemoProofFile
            || $reservation === null
            || ($target['proof_state'] === 'aprobado' && ! $hasExpectedKardex)
            || ($target['proof_state'] === 'rechazado' && $hasExpectedKardex)
        ) {
            throw new RuntimeException("La venta demo {$target['marker']} existe con un flujo incompleto o diferente.");
        }
    }

    /**
     * @param  array{marker: string, client: ?Cliente, technician: User, payment_method: string, sale_number: int}  $target
     */
    private function assertInPersonSaleIsComplete(Venta $sale, array $target): void
    {
        $detail = $sale->detalles()->first();
        $hasKardex = $detail !== null && Kardex::query()
            ->where('venta_id', $sale->id)
            ->where('producto_id', $detail->producto_id)
            ->where('tipo_movimiento', 'salida')
            ->exists();

        if (
            $sale->estado !== 'confirmada'
            || $sale->user_id !== ($target['client']?->user_id ?? $target['technician']->id)
            || $sale->cliente_id !== $target['client']?->id
            || $sale->metodo_pago !== $target['payment_method']
            || $detail === null
            || (int) $detail->cantidad !== 1
            || $sale->detalles()->count() !== 1
            || ! $hasKardex
            || $sale->comprobantes()->exists()
        ) {
            throw new RuntimeException("La venta demo presencial {$target['marker']} está incompleta o es diferente.");
        }
    }

    private function assertAvailableInventory(int $missingSales): void
    {
        if ($missingSales === 0) {
            return;
        }

        $availableStock = (int) Producto::query()
            ->selectRaw('COALESCE(SUM(stock - stock_reservado), 0) AS disponible')
            ->value('disponible');
        $availableItems = ProductoItem::query()->where('estado', 'disponible')->count();

        if ($availableStock < $missingSales || $availableItems < $missingSales) {
            throw new RuntimeException(
                "Se necesitan {$missingSales} unidades disponibles para las ventas demo; "
                ."hay {$availableStock} unidades de stock y {$availableItems} seriales."
            );
        }
    }

    /**
     * @return array{Producto, float}
     */
    private function nextAvailableProduct(): array
    {
        $products = Producto::query()
            ->whereColumn('stock', '>', 'stock_reservado')
            ->whereHas('items', fn ($query) => $query->where('estado', 'disponible'))
            ->orderByRaw('(stock - stock_reservado) DESC')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($products as $product) {
            $unitCost = ProductoItem::query()
                ->where('producto_id', $product->id)
                ->where('estado', 'disponible')
                ->whereNotNull('costo_unitario')
                ->orderBy('id')
                ->value('costo_unitario');
            $unitCost ??= Kardex::query()
                ->where('producto_id', $product->id)
                ->where('tipo_movimiento', 'entrada')
                ->whereNotNull('costo_movimiento')
                ->orderByDesc('fecha')
                ->orderByDesc('id')
                ->value('costo_movimiento');

            if ($unitCost !== null) {
                return [$product, (float) $unitCost];
            }
        }

        throw new RuntimeException('No hay productos con stock serializado y costo de entrada para las ventas demo.');
    }

    private function storeDemoProof(string $path, string $reference): bool
    {
        $disk = Storage::disk('local');
        $contents = $this->buildDemoPdf($reference);

        if ($disk->exists($path)) {
            $existingContents = Crypt::decryptString($disk->get($path));
            if (! hash_equals(hash('sha256', $contents), hash('sha256', $existingContents))) {
                throw new RuntimeException("El archivo demo {$path} no coincide con su contenido generado.");
            }

            return false;
        }

        if (! $disk->put($path, Crypt::encryptString($contents))) {
            throw new RuntimeException("No se pudo almacenar el comprobante demo {$path}.");
        }

        return true;
    }

    private function buildDemoPdf(string $reference): string
    {
        $escapedReference = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $reference);
        $stream = implode("\n", [
            'BT',
            '/F1 18 Tf',
            '50 740 Td',
            '(CJCOMP - COMPROBANTE DE PRUEBA) Tj',
            '0 -32 Td',
            '/F1 13 Tf',
            '(NO VALIDO COMO PAGO) Tj',
            '0 -28 Td',
            '/F1 10 Tf',
            '(Referencia: '.$escapedReference.') Tj',
            '0 -24 Td',
            '(Documento ficticio generado para datos de demostracion.) Tj',
            'ET',
        ]);
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
            "<< /Length ".strlen($stream)." >>\nstream\n".$stream."\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }

        $crossReferenceOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= sprintf(
            "trailer\n<< /Size %d /Root 1 0 R >>\nstartxref\n%d\n%%%%EOF\n",
            count($objects) + 1,
            $crossReferenceOffset
        );

        return $pdf;
    }

    /**
     * @return array<int, string>
     */
    private function customerEmails(): array
    {
        return array_map(
            fn (int $number): string => sprintf('cliente.cjcomp%02d@cjcomp.test', $number),
            range(1, 10)
        );
    }

    /**
     * @return array<int, string>
     */
    private function technicianEmails(): array
    {
        return array_map(
            fn (int $number): string => sprintf('tecnicocjcomp%d@gmail.com', $number),
            range(1, 5)
        );
    }
}
