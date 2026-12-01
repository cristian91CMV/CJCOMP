<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Comprobante;
use App\Models\Evidencia;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\User;
use App\Models\Venta;
use App\Notifications\ServicioAsignado;
use App\Notifications\ServicioActualizado;
use App\Notifications\ServicioCompletado;
use App\Services\InventoryService;
use Database\Seeders\TechnicianDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TechnicianWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_assigns_service_and_only_the_assigned_technician_can_update_it(): void
    {
        Notification::fake();
        $admin = $this->userWithRole('admin', 'admin@example.test');
        $technician = $this->userWithRole('tecnico', 'tech@example.test');
        $otherTechnician = $this->userWithRole('tecnico', 'other-tech@example.test');
        $client = $this->userWithRole('cliente', 'client@example.test');
        $cliente = Cliente::create([
            'user_id' => $client->id,
            'nombre' => 'Cliente',
            'apellido_paterno' => 'Prueba',
        ]);

        $this->actingAs($admin)->post(route('admin.servicios.store'), [
            'nombre_servicio' => 'Revisión de laptop',
            'cliente_id' => $cliente->id,
            'tecnico_id' => $technician->id,
            'descripcion' => 'No enciende.',
            'estado' => 'pendiente',
            'fecha_agendada' => now()->toDateString(),
            'costo_servicio' => 80,
        ])->assertRedirect(route('admin.servicios.index'));

        $servicio = Servicio::firstOrFail();
        $this->assertSame($technician->id, $servicio->tecnico_id);
        Notification::assertSentTo($technician, ServicioAsignado::class);
        $this->assertDatabaseHas('historial_servicios', [
            'servicio_id' => $servicio->id,
            'evento' => 'tecnico_asignado',
        ]);

        $otherService = $this->serviceFor($cliente, $otherTechnician);
        $otherService->update(['nombre_servicio' => 'Servicio ajeno']);
        $otherTechnician->update(['name' => 'Técnico adicional']);

        $this->actingAs($technician)
            ->get(route('tecnico.inicio'))
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($technician)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertDontSee('Clientes')
            ->assertDontSee('Agotados');

        $serviceListResponse = $this->actingAs($technician)
            ->get(route('tecnico.servicios.index'));
        $serviceListResponse->assertOk()
            ->assertSee('Revisión de laptop')
            ->assertSee('Servicio ajeno')
            ->assertSee('Técnico adicional')
            ->assertDontSee(route('tecnico.servicios.show', $otherService), false)
            ->assertSee('Costo')
            ->assertSee('Bs 80.00');
        $this->assertStringContainsString('livewire.js', $serviceListResponse->getContent());

        $this->actingAs($technician)
            ->get(route('tecnico.servicios.show', $servicio))
            ->assertOk()
            ->assertSee('Revisión de laptop')
            ->assertSee('Costo del Servicio')
            ->assertSee('Bs 80.00');

        $editResponse = $this->actingAs($technician)
            ->get(route('tecnico.servicios.edit', $servicio));
        $editResponse->assertOk()
            ->assertSee('Diagnóstico técnico')
            ->assertSee('AGREGAR EVIDENCIA')
            ->assertDontSee('name="costo_servicio"')
            ->assertSee('Bs 80.00')
            ->assertDontSee('name="cliente_id"')
            ->assertDontSee('name="tecnico_id"');
        $this->assertSame(1, substr_count($editResponse->getContent(), 'assets/js/servicios/servicios.js'));
        $this->assertSame(1, substr_count($editResponse->getContent(), 'assets/js/evidencias/evidencias.js'));

        $evidenceCreateResponse = $this->actingAs($technician)
            ->get(route('tecnico.evidencias.create', $servicio));
        $evidenceCreateResponse->assertOk()
            ->assertSee(route('tecnico.evidencias.store', $servicio), false)
            ->assertDontSee(route('admin.evidencias.store', $servicio), false);
        $this->assertSame(1, substr_count($evidenceCreateResponse->getContent(), 'assets/js/evidencias/evidencias.js'));

        $this->actingAs($otherTechnician)
            ->get(route('tecnico.servicios.show', $servicio))
            ->assertNotFound();

        $this->actingAs($technician)->put(route('tecnico.servicios.update', $servicio), [
            'estado' => 'en_progreso',
            'diagnostico_tecnico' => 'Falla en la fuente de alimentación.',
            'observaciones_tecnicas' => 'Pendiente de repuesto.',
            'cliente_id' => 999,
            'tecnico_id' => $otherTechnician->id,
            'nombre_servicio' => 'Servicio manipulado',
        ])->assertRedirect(route('tecnico.servicios.show', $servicio));

        $this->assertDatabaseHas('servicios', [
            'id' => $servicio->id,
            'nombre_servicio' => 'Revisión de laptop',
            'cliente_id' => $cliente->id,
            'tecnico_id' => $technician->id,
            'costo_servicio' => 80,
            'estado' => 'en_progreso',
            'diagnostico_tecnico' => 'Falla en la fuente de alimentación.',
            'observaciones_tecnicas' => 'Pendiente de repuesto.',
        ]);
        $this->assertDatabaseHas('historial_servicios', [
            'servicio_id' => $servicio->id,
            'usuario_id' => $technician->id,
            'evento' => 'diagnostico_actualizado',
        ]);
        Notification::assertSentTo($client, ServicioCompletado::class);
        Notification::assertSentTo($admin, ServicioActualizado::class);
        Notification::assertSentTo($otherTechnician, ServicioActualizado::class);

        $this->actingAs($technician)->put(route('tecnico.servicios.update', $servicio), [
            'estado' => 'en_progreso',
            'costo_servicio' => 9999,
        ])->assertSessionHasErrors('costo_servicio');

        $this->assertEquals(80, (float) $servicio->fresh()->costo_servicio);

        $clientServiceResponse = $this->actingAs($client)
            ->get(route('public.servicios.show', $servicio));
        $clientServiceResponse->assertOk()
            ->assertDontSee('Falla en la fuente de alimentación.')
            ->assertDontSee('Pendiente de repuesto.');
        $this->assertStringContainsString('assets/js/admin/pdf.js', $clientServiceResponse->getContent());
    }

    public function test_service_dates_are_limited_for_admin_and_technician_but_keep_unchanged_historical_dates(): void
    {
        Notification::fake();
        $admin = $this->userWithRole('admin', 'service-dates-admin@example.test');
        $technician = $this->userWithRole('tecnico', 'service-dates-tech@example.test');
        $clientUser = $this->userWithRole('cliente', 'service-dates-client@example.test');
        $cliente = Cliente::create([
            'user_id' => $clientUser->id,
            'nombre' => 'Cliente',
            'apellido_paterno' => 'Fechas',
        ]);
        $pastDate = today()->subDay()->toDateString();
        $distantDate = today()->addYear()->addDay()->toDateString();
        $serviceData = [
            'nombre_servicio' => 'Revisión de fechas',
            'cliente_id' => $cliente->id,
            'descripcion' => 'Validar el rango de agenda.',
            'fecha_agendada' => today()->toDateString(),
            'fecha_estimada_entrega' => null,
        ];

        $this->actingAs($admin)
            ->get(route('admin.servicios.create'))
            ->assertOk()
            ->assertSee('min="'.today()->toDateString().'"', false)
            ->assertSee('max="'.today()->addYear()->toDateString().'"', false);

        $this->actingAs($technician)
            ->get(route('tecnico.servicios.create'))
            ->assertOk()
            ->assertSee('min="'.today()->toDateString().'"', false)
            ->assertSee('max="'.today()->addYear()->toDateString().'"', false);

        $this->actingAs($admin)
            ->post(route('admin.servicios.store'), [
                ...$serviceData,
                'tecnico_id' => $technician->id,
                'estado' => 'pendiente',
                'costo_servicio' => 50,
                'fecha_agendada' => $pastDate,
            ])
            ->assertSessionHasErrors('fecha_agendada');

        $this->actingAs($admin)
            ->post(route('admin.servicios.store'), [
                ...$serviceData,
                'tecnico_id' => $technician->id,
                'estado' => 'pendiente',
                'costo_servicio' => 50,
                'fecha_estimada_entrega' => $distantDate,
            ])
            ->assertSessionHasErrors('fecha_estimada_entrega');

        $this->actingAs($technician)
            ->post(route('tecnico.servicios.store'), [
                ...$serviceData,
                'fecha_agendada' => $pastDate,
            ])
            ->assertSessionHasErrors('fecha_agendada');

        $this->actingAs($technician)
            ->post(route('tecnico.servicios.store'), [
                ...$serviceData,
                'fecha_estimada_entrega' => $distantDate,
            ])
            ->assertSessionHasErrors('fecha_estimada_entrega');

        $historicalStart = today()->subDays(5)->toDateString();
        $historicalEnd = today()->subDays(3)->toDateString();
        $historicalService = Servicio::create([
            'nombre_servicio' => 'Servicio histórico',
            'cliente_id' => $cliente->id,
            'estado' => 'completado',
            'fecha_agendada' => $historicalStart,
            'fecha_estimada_entrega' => $historicalEnd,
            'costo_servicio' => 50,
        ]);

        $historicalUpdate = [
            'nombre_servicio' => 'Servicio histórico',
            'cliente_id' => $cliente->id,
            'tecnico_id' => null,
            'descripcion' => 'Se conserva el registro.',
            'estado' => 'completado',
            'fecha_agendada' => $historicalStart,
            'fecha_estimada_entrega' => $historicalEnd,
            'costo_servicio' => 50,
        ];

        $this->actingAs($admin)
            ->withSession(['_old_input' => []])
            ->get(route('admin.servicios.edit', $historicalService))
            ->assertOk()
            ->assertSee('min="'.$historicalStart.'"', false)
            ->assertSee('max="'.today()->addYear()->toDateString().'"', false);

        $this->actingAs($admin)
            ->put(route('admin.servicios.update', $historicalService), $historicalUpdate)
            ->assertRedirect(route('admin.servicios.index'));

        $this->actingAs($admin)
            ->put(route('admin.servicios.update', $historicalService), [
                ...$historicalUpdate,
                'fecha_agendada' => today()->subDays(4)->toDateString(),
            ])
            ->assertSessionHasErrors('fecha_agendada');
    }

    public function test_technician_can_consult_product_prices_without_edit_actions(): void
    {
        $technician = $this->userWithRole('tecnico', 'products-tech@example.test');
        $product = Producto::create([
            'nombre' => 'Memoria de prueba',
            'marca' => 'CJ Test',
            'precio' => 456.78,
            'stock' => 5,
            'stock_reservado' => 2,
        ]);

        $this->actingAs($technician)
            ->get(route('tecnico.productos.index'))
            ->assertOk()
            ->assertSee('Consulta de Productos')
            ->assertSee('Memoria de prueba')
            ->assertSee('456.78 Bs')
            ->assertDontSee('AGREGAR PRODUCTO')
            ->assertDontSee('data-delete-entity="productos"')
            ->assertDontSee('name="precio"');

        $this->actingAs($technician)
            ->get(route('admin.productos.index'))
            ->assertForbidden();

        $this->actingAs($technician)
            ->get(route('admin.clientes.index'))
            ->assertForbidden();

        $this->actingAs($technician)
            ->get(route('admin.ventas.index'))
            ->assertForbidden();

        $this->actingAs($technician)
            ->get(route('public.productos.show', $product))
            ->assertRedirect(route('tecnico.productos.index'));

        $this->actingAs($technician)
            ->post(route('productos.reservar', $product))
            ->assertForbidden();
    }

    public function test_technician_can_create_owned_services_and_generate_a_finalized_pdf_without_cost(): void
    {
        $technician = $this->userWithRole('tecnico', 'create-service-tech@example.test');
        $otherTechnician = $this->userWithRole('tecnico', 'other-create-service-tech@example.test');
        $client = $this->userWithRole('cliente', 'create-service-client@example.test');
        $cliente = Cliente::create([
            'user_id' => $client->id,
            'nombre' => 'Cliente',
            'apellido_paterno' => 'Nuevo',
        ]);

        $this->actingAs($technician)
            ->get(route('tecnico.servicios.create'))
            ->assertOk()
            ->assertSee(route('tecnico.clientes.create', ['context' => 'servicio']), false)
            ->assertDontSee('name="costo_servicio"')
            ->assertDontSee('name="tecnico_id"');

        $this->actingAs($technician)->post(route('tecnico.servicios.store'), [
            'nombre_servicio' => 'Diagnóstico de equipo',
            'cliente_id' => $cliente->id,
            'tecnico_id' => $otherTechnician->id,
            'estado' => 'finalizado',
            'costo_servicio' => 999,
            'descripcion' => 'Equipo recibido para revisión.',
            'fecha_agendada' => now()->toDateString(),
        ])->assertRedirect();

        $servicio = Servicio::where('nombre_servicio', 'Diagnóstico de equipo')->firstOrFail();
        $this->assertSame($technician->id, $servicio->tecnico_id);
        $this->assertSame('pendiente', $servicio->estado);
        $this->assertSame('0', (string) $servicio->costo_servicio);

        $this->actingAs($technician)->put(route('tecnico.servicios.update', $servicio), [
            'estado' => 'finalizado',
            'diagnostico_tecnico' => 'El equipo funciona correctamente.',
            'costo_servicio' => 125,
        ])->assertRedirect(route('tecnico.servicios.show', $servicio))
            ->assertSessionHas('servicio_pdf_url', route('tecnico.servicios.pdf', $servicio));

        $this->assertEquals(125, (float) $servicio->fresh()->costo_servicio);
        $this->assertDatabaseHas('historial_servicios', [
            'servicio_id' => $servicio->id,
            'usuario_id' => $technician->id,
            'evento' => 'costo_servicio_actualizado',
        ]);

        $this->actingAs($technician)
            ->get(route('tecnico.servicios.show', $servicio))
            ->assertOk()
            ->assertDontSee(route('tecnico.servicios.edit', $servicio), false)
            ->assertSee(route('tecnico.servicios.pdf', $servicio), false)
            ->assertSee('¿Deseas abrir ahora el PDF del servicio?');

        $this->actingAs($technician)->get(route('tecnico.servicios.edit', $servicio))->assertNotFound();
        $this->actingAs($technician)->put(route('tecnico.servicios.update', $servicio), [
            'estado' => 'en_progreso',
        ])->assertNotFound();
        $this->actingAs($technician)
            ->get(route('tecnico.servicios.show', $servicio))
            ->assertOk()
            ->assertDontSee(route('tecnico.servicios.edit', $servicio), false)
            ->assertSee(route('tecnico.servicios.pdf', $servicio), false);

        Pdf::fake();
        $this->actingAs($technician)
            ->get(route('tecnico.servicios.pdf', $servicio))
            ->assertOk();
        Pdf::assertRespondedWithPdf(fn ($pdf) => $pdf->viewName === 'admin.servicios.reports.reporte_servicios');

        $reportHtml = view('admin.servicios.reports.reporte_servicios', [
            'servicio' => $servicio->fresh()->load(['cliente.user', 'evidencias']),
            'evidenciaImagenes' => [],
        ])->render();
        $this->assertStringNotContainsString('Costo total', $reportHtml);
        $this->assertStringNotContainsString('Bs 0.00', $reportHtml);

        $this->actingAs($otherTechnician)
            ->get(route('tecnico.servicios.pdf', $servicio))
            ->assertNotFound();
    }

    public function test_technician_can_register_client_and_point_of_sale_with_database_prices_and_invoice(): void
    {
        $technician = $this->userWithRole('tecnico', 'pos-tech@example.test');
        Role::firstOrCreate(['name' => 'cliente', 'guard_name' => 'web']);

        $this->actingAs($technician)
            ->get(route('tecnico.clientes.create', ['context' => 'venta']))
            ->assertOk()
            ->assertSee(route('tecnico.clientes.store'), false)
            ->assertDontSee('name="usuario"')
            ->assertDontSee('name="password"');

        $this->actingAs($technician)->post(route('tecnico.clientes.store'), [
            'context' => 'venta',
            'name' => 'Cliente Presencial',
            'email' => 'pos-client@example.test',
            'nombre' => 'Cliente',
            'apellido_paterno' => 'Presencial',
            'razon_social' => 'Cliente Presencial S.R.L.',
            'nit' => '12345678',
        ])->assertRedirect();

        $client = User::where('email', 'pos-client@example.test')->firstOrFail();
        $cliente = $client->cliente;
        $credentials = session('generated_credentials');
        $this->assertTrue($client->hasRole('cliente'));
        $this->assertTrue(Hash::check($credentials['password'], $client->password));
        $this->assertSame('12345678', $cliente->datosFiscales->nit);

        $product = Producto::create([
            'nombre' => 'Producto presencial',
            'marca' => 'CJ Test',
            'precio' => 125.50,
        ]);
        app(InventoryService::class)->registerEntry($product->id, 2, 70, ['POS-SERIE-1', 'POS-SERIE-2']);

        $this->actingAs($technician)->get(route('tecnico.ventas.create'))
            ->assertOk()
            ->assertSee('Producto presencial')
            ->assertSee('125.50 Bs')
            ->assertSee('Efectivo')
            ->assertSee('QR')
            ->assertDontSee('Tarjeta')
            ->assertDontSee('Transferencia');

        $this->actingAs($technician)->post(route('tecnico.ventas.store'), [
            'cliente_id' => $cliente->id,
            'metodo_pago' => 'Tarjeta',
            'detalles' => [
                ['producto_id' => $product->id, 'cantidad' => 1],
            ],
        ])->assertSessionHasErrors('metodo_pago');
        $this->get(route('tecnico.ventas.index'))
            ->assertOk()
            ->assertSee('Registrar venta');

        $this->actingAs($technician)->post(route('tecnico.ventas.store'), [
            'cliente_id' => $cliente->id,
            'metodo_pago' => 'Efectivo',
            'detalles' => [
                ['producto_id' => $product->id, 'cantidad' => 1, 'precio_unitario' => 0],
            ],
        ])->assertRedirect();

        $sale = Venta::with(['detalles', 'historial', 'datosFiscales'])->firstOrFail();
        $this->assertSame('confirmada', $sale->estado);
        $this->assertSame($client->id, $sale->user_id);
        $this->assertSame('125.50', (string) $sale->detalles->first()->precio_unitario);
        $this->assertSame('Cliente Presencial S.R.L.', $sale->datosFiscales->razon_social);
        $this->assertSame(1, $product->fresh()->stock);
        $this->assertDatabaseHas('historial_ventas', [
            'venta_id' => $sale->id,
            'id_usuario' => $technician->id,
            'accion' => 'venta_presencial_registrada',
        ]);

        $this->actingAs($technician)
            ->get(route('tecnico.ventas.show', $sale))
            ->assertOk()
            ->assertSee('Producto presencial')
            ->assertSee('Generar factura')
            ->assertDontSee('Anular venta');

        $this->actingAs($technician)
            ->get(route('admin.ventas.edit', $sale))
            ->assertForbidden();
        $this->get(route('tecnico.ventas.show', $sale))
            ->assertOk();
        $this->get('/tecnico/ventas/'.$sale->id.'/edit')
            ->assertNotFound();
        $this->patch('/admin/ventas/'.$sale->id.'/anular')
            ->assertForbidden();

        $otherTechnician = $this->userWithRole('tecnico', 'other-pos-tech@example.test');
        $this->actingAs($otherTechnician)
            ->get(route('tecnico.ventas.show', $sale))
            ->assertNotFound();

        Pdf::fake();
        $this->actingAs($technician)
            ->post(route('tecnico.ventas.facturar', $sale))
            ->assertOk();
        Pdf::assertRespondedWithPdf(fn ($pdf) => $pdf->viewName === 'cliente.factura');
        $this->assertNotNull($sale->fresh()->facturada_at);

        $this->actingAs($technician)
            ->get(route('tecnico.ventas.create'))
            ->assertOk()
            ->assertSee('Cliente')
            ->assertSee('opcional')
            ->assertSee('Venta sin cliente registrado');

        $this->actingAs($technician)->post(route('tecnico.ventas.store'), [
            'cliente_id' => null,
            'metodo_pago' => 'QR',
            'razon_social' => '',
            'nit' => '',
            'detalles' => [
                ['producto_id' => $product->id, 'cantidad' => 1],
            ],
        ])->assertRedirect();

        $anonymousSale = Venta::whereNull('cliente_id')->with(['datosFiscales', 'detalles'])->firstOrFail();
        $this->assertSame('confirmada', $anonymousSale->estado);
        $this->assertSame($technician->id, $anonymousSale->user_id);
        $this->assertSame('S/N', $anonymousSale->datosFiscales->razon_social);
        $this->assertSame('S/N', $anonymousSale->datosFiscales->nit);
        $this->assertSame(0, $product->fresh()->stock);

        $this->actingAs($technician)
            ->post(route('tecnico.ventas.facturar', $anonymousSale))
            ->assertOk();
    }

    public function test_technician_can_review_customer_payment_proofs_but_not_approve_a_sale_they_created(): void
    {
        Storage::fake('local');
        Notification::fake();
        $technician = $this->userWithRole('tecnico', 'proof-review-tech@example.test');
        $client = $this->userWithRole('cliente', 'proof-review-client@example.test');
        $cliente = Cliente::create([
            'user_id' => $client->id,
            'nombre' => 'Cliente',
            'apellido_paterno' => 'Compra',
        ]);
        $product = Producto::create([
            'nombre' => 'Producto con comprobante',
            'marca' => 'CJ Test',
            'precio' => 80,
        ]);
        app(InventoryService::class)->registerEntry($product->id, 1, 45, ['PROOF-SERIE-1']);

        $this->actingAs($client)->post(route('cliente.productos.comprar', $product), [
            'comprobante' => UploadedFile::fake()->image('pago.png'),
            'razon_social' => 'Cliente Compra',
            'nit' => '23456789',
        ])->assertRedirect(route('cliente.compras.index'));

        $sale = Venta::with('comprobantes')->firstOrFail();
        $proof = $sale->comprobantes->firstOrFail();
        $this->actingAs($technician)
            ->get(route('tecnico.ventas.show', $sale))
            ->assertOk()
            ->assertSee('Comprobante #'.$proof->id_comprobante);
        $this->get(route('tecnico.comprobantes.imagen', $proof))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->patch(route('tecnico.comprobantes.aprobar', $proof))
            ->assertRedirect();
        $this->assertSame('confirmada', $sale->fresh()->estado);
        $this->assertSame('aprobado', $proof->fresh()->estado);
        $this->assertDatabaseHas('historial_ventas', [
            'venta_id' => $sale->id,
            'id_usuario' => $technician->id,
            'accion' => 'comprobante_aprobado',
        ]);

        $secondProduct = Producto::create([
            'nombre' => 'Producto para rechazo',
            'marca' => 'CJ Test',
            'precio' => 60,
        ]);
        app(InventoryService::class)->registerEntry($secondProduct->id, 1, 35, ['PROOF-SERIE-2']);
        $this->actingAs($client)->post(route('cliente.productos.comprar', $secondProduct), [
            'comprobante' => UploadedFile::fake()->image('pago-rechazo.png'),
            'razon_social' => 'Cliente Compra',
            'nit' => '23456789',
        ])->assertRedirect(route('cliente.compras.index'));
        $secondProof = Comprobante::where('venta_id', '!=', $sale->id)->firstOrFail();
        $this->actingAs($technician)->patch(route('tecnico.comprobantes.rechazar', $secondProof), [
            'motivo_rechazo' => 'El monto no coincide.',
        ])->assertRedirect();
        $this->assertSame('rechazado', $secondProof->fresh()->estado);

        $ownSale = Venta::create([
            'user_id' => $client->id,
            'cliente_id' => $cliente->id,
            'fecha' => now(),
            'estado' => 'borrador',
        ]);
        $ownSale->historial()->create([
            'id_usuario' => $technician->id,
            'accion' => 'venta_presencial_registrada',
            'descripcion' => 'Venta creada por el técnico.',
            'fecha' => now(),
        ]);
        $ownProof = $ownSale->comprobantes()->create([
            'imagen' => 'comprobantes/own-proof.png.enc',
            'fecha_envio' => now(),
            'estado' => 'pendiente',
        ]);

        $this->patch(route('tecnico.comprobantes.aprobar', $ownProof))
            ->assertNotFound();
        $this->patch(route('tecnico.comprobantes.rechazar', $ownProof), [
            'motivo_rechazo' => 'No autorizado.',
        ])->assertNotFound();
        $this->get(route('tecnico.ventas.show', $ownSale))
            ->assertOk()
            ->assertDontSee('Aprobar compra');
        \Livewire\Livewire::test(\App\Livewire\Admin\SaleTable::class)
            ->assertSee('Comprobante #'.$ownProof->id_comprobante)
            ->assertDontSee('Aprobar');
    }

    public function test_technician_dashboard_uses_only_assigned_service_queries(): void
    {
        $technician = $this->userWithRole('tecnico', 'dashboard-tech@example.test');
        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = strtolower($query->sql);
        });

        $this->actingAs($technician)
            ->get(route('admin.dashboard'))
            ->assertOk();

        $this->assertFalse(collect($queries)->contains(fn (string $sql) => str_contains($sql, 'productos')));
        $this->assertFalse(collect($queries)->contains(fn (string $sql) => str_contains($sql, 'clientes')));
    }

    public function test_technician_evidence_is_private_and_readable_only_by_authorized_users(): void
    {
        Storage::fake('local');
        $technician = $this->userWithRole('tecnico', 'evidence-tech@example.test');
        $otherTechnician = $this->userWithRole('tecnico', 'other-evidence-tech@example.test');
        $client = $this->userWithRole('cliente', 'evidence-client@example.test');
        $otherClient = $this->userWithRole('cliente', 'other-client@example.test');
        $cliente = Cliente::create([
            'user_id' => $client->id,
            'nombre' => 'Cliente',
            'apellido_paterno' => 'Propietario',
        ]);
        $otherCliente = Cliente::create([
            'user_id' => $otherClient->id,
            'nombre' => 'Otro',
            'apellido_paterno' => 'Cliente',
        ]);
        $servicio = $this->serviceFor($cliente, $technician);
        $otherService = $this->serviceFor($otherCliente, $otherTechnician);

        $this->actingAs($technician)
            ->post(route('tecnico.evidencias.store', $servicio), [
                'imagen' => UploadedFile::fake()->image('diagnostico.png'),
                'descripcion_progreso' => 'Conector dañado.',
            ], [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $evidencia = Evidencia::firstOrFail();
        $this->assertSame('local', $evidencia->disco);
        Storage::disk('local')->assertExists('evidencias/'.$evidencia->archivo_ruta);

        $this->actingAs($technician)
            ->get(route('evidencias.archivo', $evidencia))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->actingAs($client)
            ->get(route('evidencias.archivo', $evidencia))
            ->assertOk();

        $this->actingAs($otherClient)
            ->get(route('evidencias.archivo', $evidencia))
            ->assertNotFound();

        $this->actingAs($technician)
            ->postJson(route('tecnico.evidencias.store', $otherService), [
                'imagen' => UploadedFile::fake()->image('otra.png'),
                'descripcion_progreso' => 'Intento no autorizado.',
            ])
            ->assertNotFound();

        $this->actingAs($technician)->put(route('tecnico.servicios.update', $servicio), [
            'estado' => 'finalizado',
        ])->assertRedirect(route('tecnico.servicios.show', $servicio));

        $this->actingAs($technician)
            ->get(route('tecnico.evidencias.create', $servicio))
            ->assertNotFound();
        $this->actingAs($technician)
            ->put(route('tecnico.evidencias.update', $evidencia), [
                'descripcion_progreso' => 'No debería cambiarse.',
            ])
            ->assertNotFound();
        $this->actingAs($technician)
            ->delete(route('tecnico.evidencias.destroy', $evidencia))
            ->assertNotFound();
        $this->assertDatabaseHas('evidencias', ['id' => $evidencia->id]);
        Storage::disk('local')->assertExists('evidencias/'.$evidencia->archivo_ruta);
    }

    public function test_admin_can_create_a_technician_account_without_a_customer_profile_and_technician_login_redirects(): void
    {
        $admin = $this->userWithRole('admin', 'account-admin@example.test');
        Role::firstOrCreate(['name' => 'tecnico', 'guard_name' => 'web']);
        $this->actingAs($admin)->post(route('admin.usuarios.store'), [
            'tipo_usuario' => 'nuevo',
            'name' => 'Técnico de servicio',
            'email' => 'new-technician@example.test',
            'password' => 'strong-password',
            'password_confirmation' => 'strong-password',
            'rol' => 'tecnico',
        ])->assertRedirect(route('admin.usuarios.index'));

        $technician = User::where('email', 'new-technician@example.test')->firstOrFail();
        $this->assertSame('Técnico de servicio', $technician->name);
        $this->assertTrue($technician->hasRole('tecnico'));
        $this->assertNull($technician->cliente);

        auth()->logout();
        $this->post(route('login'), [
            'email' => 'new-technician@example.test',
            'password' => 'strong-password',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_technician_with_an_archived_assignment_cannot_be_demoted_or_deleted(): void
    {
        $admin = $this->userWithRole('admin', 'archive-admin@example.test');
        $technician = $this->userWithRole('tecnico', 'archive-tech@example.test');
        $client = $this->userWithRole('cliente', 'archive-client@example.test');
        $cliente = Cliente::create([
            'user_id' => $client->id,
            'nombre' => 'Cliente',
            'apellido_paterno' => 'Histórico',
        ]);
        $service = $this->serviceFor($cliente, $technician);
        $service->delete();

        $this->actingAs($admin)
            ->put(route('admin.usuarios.update', $technician), [
                'name' => $technician->name,
                'email' => $technician->email,
                'rol' => 'admin',
            ])
            ->assertSessionHasErrors('rol');

        $this->delete(route('admin.usuarios.destroy', $technician))
            ->assertSessionHasErrors('error');

        $this->assertDatabaseHas('users', ['id' => $technician->id]);
    }

    public function test_demo_seeder_creates_isolated_assigned_service_idempotently(): void
    {
        Notification::fake();
        config([
            'services.technician_demo.enabled' => true,
            'services.technician_demo.name' => 'Técnico Demo',
            'services.technician_demo.email' => 'seeded-tech@example.test',
            'services.technician_demo.password' => 'local-demo-password-123',
            'services.technician_demo.client_id' => null,
            'services.technician_demo.client_email' => 'seeded-client@example.test',
        ]);

        $this->seed(TechnicianDemoSeeder::class);
        $this->seed(TechnicianDemoSeeder::class);

        $technician = User::where('email', 'seeded-tech@example.test')->firstOrFail();
        $this->assertTrue($technician->hasRole('tecnico'));
        $this->assertNull($technician->cliente);
        $this->assertSame(5, Servicio::where('tecnico_id', $technician->id)->count());
        $this->assertSame(5, DB::table('historial_servicios')
            ->where('usuario_id', $technician->id)
            ->where('evento', 'servicio_creado')
            ->count());
        $this->assertEqualsCanonicalizing(
            ['pendiente', 'iniciado', 'en_progreso', 'completado', 'finalizado'],
            Servicio::where('tecnico_id', $technician->id)->pluck('estado')->all()
        );
        $this->assertDatabaseHas('clientes', [
            'nombre' => 'Cliente de demostración',
            'apellido_paterno' => 'Técnico',
        ]);
    }

    private function userWithRole(string $role, string $email): User
    {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);

        $user = User::create([
            'name' => ucfirst($role).' de prueba',
            'email' => $email,
            'password' => bcrypt('password'),
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function serviceFor(Cliente $cliente, User $technician): Servicio
    {
        return Servicio::create([
            'nombre_servicio' => 'Servicio asignado',
            'cliente_id' => $cliente->id,
            'tecnico_id' => $technician->id,
            'estado' => 'pendiente',
            'fecha_agendada' => now()->toDateString(),
            'costo_servicio' => 0,
        ]);
    }
}
