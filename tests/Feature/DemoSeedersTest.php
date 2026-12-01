<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Comprobante;
use App\Models\Kardex;
use App\Models\Producto;
use App\Models\Reserva;
use App\Models\Servicio;
use App\Models\User;
use App\Models\Venta;
use App\Services\InventoryService;
use Database\Seeders\DemoClientSeeder;
use Database\Seeders\DemoSalesServicesSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TechnicianSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DemoSeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_technician_seeder_replaces_only_unreferenced_legacy_demo_accounts(): void
    {
        $this->seed(RoleSeeder::class);
        $clientUser = User::create([
            'name' => 'Cliente de prueba',
            'email' => 'legacy-client@example.test',
            'password' => Hash::make('password'),
        ]);
        $clientUser->assignRole('cliente');
        $client = Cliente::create([
            'user_id' => $clientUser->id,
            'nombre' => 'Cliente',
            'apellido_paterno' => 'Prueba',
        ]);

        $safeLegacyTechnician = $this->createTechnician('safe-legacy@example.test');
        $safeLegacyService = $this->createLegacyService(
            $client,
            $safeLegacyTechnician,
            'Servicio de demostración técnica'
        );

        $activeLegacyTechnician = $this->createTechnician('active-legacy@example.test');
        foreach ([
            'Servicio de demostración técnica',
            'Servicio demo - iniciado',
            'Servicio demo - en progreso',
            'Servicio demo - completado',
            'Servicio demo - finalizado',
        ] as $serviceName) {
            $this->createLegacyService($client, $activeLegacyTechnician, $serviceName);
        }
        $activeService = Servicio::withoutEvents(fn () => Servicio::create([
            'nombre_servicio' => 'Servicio activo del cliente',
            'estado' => 'iniciado',
            'fecha_agendada' => now()->toDateString(),
            'cliente_id' => $client->id,
            'tecnico_id' => $activeLegacyTechnician->id,
        ]));

        $this->seed(TechnicianSeeder::class);

        $this->assertDatabaseMissing('users', ['id' => $safeLegacyTechnician->id]);
        $this->assertNull($safeLegacyService->fresh()->tecnico_id);
        $this->assertDatabaseHas('users', ['id' => $activeLegacyTechnician->id]);
        $this->assertSame($activeLegacyTechnician->id, $activeService->fresh()->tecnico_id);

        $demoTechnicians = User::role('tecnico')
            ->whereIn('email', array_map(
                fn (int $number): string => sprintf('tecnicocjcomp%d@gmail.com', $number),
                range(1, 5)
            ))
            ->orderBy('email')
            ->get();

        $this->assertCount(5, $demoTechnicians);
        $this->assertSame('Juan Armando', $demoTechnicians->first()->name);
        $this->assertTrue(Hash::check('tecnico123', $demoTechnicians->first()->password));
        $this->assertNotNull($demoTechnicians->first()->email_verified_at);
    }

    public function test_demo_clients_sales_services_and_kardex_are_complete_and_idempotent(): void
    {
        Storage::fake('local');
        $this->seed(RoleSeeder::class);
        $admin = User::create([
            'name' => 'Administrador de prueba',
            'email' => 'demo-admin@example.test',
            'password' => Hash::make('password'),
        ]);
        $admin->assignRole(Role::where('name', 'admin')->firstOrFail());

        $this->seed(TechnicianSeeder::class);
        $this->seed(DemoClientSeeder::class);
        $this->seed(DemoClientSeeder::class);

        $product = Producto::create([
            'nombre' => 'Producto de prueba demo',
            'marca' => 'CJCOMP',
            'precio' => 100,
        ]);
        app(InventoryService::class)->registerEntry(
            $product->id,
            60,
            40,
            array_map(fn (int $number): string => sprintf('DEMO-TEST-%03d', $number), range(1, 60))
        );

        $this->seed(DemoSalesServicesSeeder::class);

        $onlineSales = Venta::where('observaciones', 'like', '[CJCOMP-DEMO-ONLINE-%');
        $onlineSaleIds = $onlineSales->pluck('id');
        $inPersonSaleIds = Venta::where('observaciones', 'like', '[CJCOMP-DEMO-PRESENCIAL-%')->pluck('id');
        $demoSaleIds = $onlineSaleIds->merge($inPersonSaleIds);

        $this->assertSame(10, User::role('cliente')->where('email', 'like', 'cliente.cjcomp%@cjcomp.test')->count());
        $this->assertSame(50, $onlineSaleIds->count());
        $this->assertSame(5, $inPersonSaleIds->count());
        $this->assertSame(40, Comprobante::whereIn('venta_id', $onlineSaleIds)->where('estado', 'aprobado')->count());
        $this->assertSame(10, Comprobante::whereIn('venta_id', $onlineSaleIds)->where('estado', 'rechazado')->count());
        $this->assertSame(10, Reserva::whereIn('venta_id', $onlineSaleIds)->where('estado', 'pendiente')->count());
        $this->assertSame(45, Kardex::whereIn('venta_id', $demoSaleIds)->where('tipo_movimiento', 'salida')->count());
        $this->assertSame(0, Venta::whereIn('id', $inPersonSaleIds)->whereNotIn('metodo_pago', ['Efectivo', 'QR'])->count());
        $this->assertSame(2, Servicio::where('diagnostico_tecnico', 'like', '[CJCOMP-DEMO-SERVICIO-%')->where('estado', 'finalizado')->count());
        $this->assertSame(2, Servicio::where('diagnostico_tecnico', 'like', '[CJCOMP-DEMO-SERVICIO-%')->where('estado', 'completado')->count());
        $this->assertSame(1, Servicio::where('diagnostico_tecnico', 'like', '[CJCOMP-DEMO-SERVICIO-%')->where('estado', 'en_progreso')->count());

        foreach (User::role('cliente')->where('email', 'like', 'cliente.cjcomp%@cjcomp.test')->get() as $clientUser) {
            $this->assertSame(
                5,
                Venta::where('cliente_id', $clientUser->cliente->id)
                    ->where('observaciones', 'like', '[CJCOMP-DEMO-ONLINE-%')
                    ->count()
            );
        }

        $anonymousSale = Venta::where('observaciones', '[CJCOMP-DEMO-PRESENCIAL-05]')->firstOrFail();
        $this->assertNull($anonymousSale->cliente_id);
        $this->assertSame('S/N', $anonymousSale->datosFiscales->razon_social);
        $this->assertSame('S/N', $anonymousSale->datosFiscales->nit);

        $proof = Comprobante::whereIn('venta_id', $onlineSaleIds)->firstOrFail();
        $pdf = Crypt::decryptString(Storage::disk('local')->get($proof->imagen));
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('NO VALIDO COMO PAGO', $pdf);

        $this->seed(DemoSalesServicesSeeder::class);
        $this->assertSame(55, Venta::whereIn('id', $demoSaleIds)->count());
        $this->assertSame(45, Kardex::whereIn('venta_id', $demoSaleIds)->where('tipo_movimiento', 'salida')->count());
        $this->assertSame(5, Servicio::where('diagnostico_tecnico', 'like', '[CJCOMP-DEMO-SERVICIO-%')->count());
    }

    private function createTechnician(string $email): User
    {
        $technician = User::create([
            'name' => 'Técnico legado',
            'email' => $email,
            'password' => Hash::make('password'),
        ]);
        $technician->assignRole('tecnico');

        return $technician;
    }

    private function createLegacyService(Cliente $client, User $technician, string $name): Servicio
    {
        return Servicio::withoutEvents(fn () => Servicio::create([
            'nombre_servicio' => $name,
            'descripcion' => 'Registro de demostración para validar el flujo del técnico.',
            'estado' => 'pendiente',
            'fecha_agendada' => now()->toDateString(),
            'cliente_id' => $client->id,
            'tecnico_id' => $technician->id,
        ]));
    }
}
