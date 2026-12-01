<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Evidencia;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ServiceReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_short_service_report_fits_on_one_page(): void
    {
        $user = User::create([
            'name' => 'Cliente de prueba',
            'email' => 'service-report@example.test',
            'password' => bcrypt('password'),
        ]);
        $cliente = Cliente::create([
            'user_id' => $user->id,
            'nombre' => 'Cliente',
            'apellido_paterno' => 'Prueba',
            'telefono' => '70000000',
        ]);
        $servicio = Servicio::create([
            'nombre_servicio' => 'Mantenimiento de equipo',
            'descripcion' => 'Limpieza y revisión general.',
            'estado' => 'finalizado',
            'fecha_agendada' => '2026-11-30',
            'fecha_finalizacion' => '2026-11-30 14:30:00',
            'costo_servicio' => 150,
            'cliente_id' => $cliente->id,
        ])->load(['cliente.user', 'evidencias']);

        $pdf = base64_decode(Pdf::view('admin.servicios.reports.reporte_servicios', compact('servicio'))->base64(), true);

        $this->assertIsString($pdf);
        $this->assertStringStartsWith('%PDF-', $pdf);
        preg_match_all('~/Type\s*/Page\b~', $pdf, $pages);
        $this->assertCount(1, $pages[0]);
    }

    public function test_a_long_service_report_continues_on_additional_pages(): void
    {
        $user = User::create([
            'name' => 'Cliente de prueba',
            'email' => 'long-service-report@example.test',
            'password' => bcrypt('password'),
        ]);
        $cliente = Cliente::create([
            'user_id' => $user->id,
            'nombre' => 'Cliente',
            'apellido_paterno' => 'Prueba',
        ]);
        $servicio = Servicio::create([
            'nombre_servicio' => 'Diagnóstico detallado',
            'descripcion' => str_repeat('Diagnóstico y reparación del equipo. ', 300),
            'estado' => 'finalizado',
            'fecha_agendada' => '2026-11-30',
            'costo_servicio' => 150,
            'cliente_id' => $cliente->id,
        ])->load(['cliente.user', 'evidencias']);

        $pdf = base64_decode(Pdf::view('admin.servicios.reports.reporte_servicios', compact('servicio'))->base64(), true);

        $this->assertIsString($pdf);
        preg_match_all('~/Type\s*/Page\b~', $pdf, $pages);
        $this->assertGreaterThan(1, count($pages[0]));
    }

    public function test_admin_service_report_embeds_private_evidence_images(): void
    {
        Storage::fake('local');
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin = User::create([
            'name' => 'Administrador',
            'email' => 'service-pdf-admin@example.test',
            'password' => bcrypt('password'),
        ]);
        $admin->assignRole('admin');

        $clientUser = User::create([
            'name' => 'Cliente',
            'email' => 'service-pdf-client@example.test',
            'password' => bcrypt('password'),
        ]);
        $client = Cliente::create([
            'user_id' => $clientUser->id,
            'nombre' => 'Cliente',
            'apellido_paterno' => 'PDF',
        ]);
        $service = Servicio::create([
            'nombre_servicio' => 'Servicio con evidencia privada',
            'estado' => 'finalizado',
            'fecha_agendada' => '2026-11-30',
            'fecha_finalizacion' => '2026-11-30 14:30:00',
            'cliente_id' => $client->id,
        ]);
        $file = UploadedFile::fake()->image('evidencia.png');
        $path = $file->storeAs('evidencias', 'evidencia.png', 'local');
        Evidencia::create([
            'servicio_id' => $service->id,
            'archivo_ruta' => 'evidencia.png',
            'descripcion_progreso' => 'Trabajo realizado.',
            'disco' => 'local',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.servicios.pdf', $service));

        $response->assertOk();
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        Storage::disk('local')->assertExists($path);
    }
}
