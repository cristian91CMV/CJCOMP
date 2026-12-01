<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Comprobante;
use App\Models\HistorialVenta;
use App\Models\Kardex;
use App\Models\Producto;
use App\Models\ProductoItem;
use App\Models\Reserva;
use App\Models\User;
use App\Models\Venta;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductPurchaseApprovalTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $name, string $email, string $role): User
    {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => bcrypt('password'),
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function productWithStock(string $serial = 'YAPE-SERIE-1'): Producto
    {
        $product = Producto::create([
            'nombre' => 'Producto Yape',
            'marca' => 'Marca',
            'precio' => 100,
        ]);

        app(InventoryService::class)->registerEntry($product->id, 1, 60, [$serial]);

        return $product->fresh();
    }

    private function customer(User $user): Cliente
    {
        return Cliente::create([
            'user_id' => $user->id,
            'nombre' => $user->name,
            'apellido_paterno' => 'Prueba',
        ]);
    }

    public function test_customer_payment_request_reserves_stock_until_admin_approval(): void
    {
        Storage::fake('local');
        $clientUser = $this->user('Cliente', 'yape-client@example.test', 'cliente');
        $client = $this->customer($clientUser);
        $admin = $this->user('Administrador', 'yape-admin@example.test', 'admin');
        $technician = $this->user('Técnico', 'yape-tech@example.test', 'tecnico');
        $product = $this->productWithStock();

        $this->actingAs($clientUser)
            ->post(route('cliente.productos.comprar', $product), [
                'comprobante' => UploadedFile::fake()->image('pago.png'),
                'razon_social' => 'Cliente Prueba S.R.L.',
                'nit' => '123456789',
            ])
            ->assertRedirect(route('cliente.compras.index'))
            ->assertSessionHas('success');

        $sale = Venta::with(['reservas', 'comprobantes'])->firstOrFail();
        $comprobante = $sale->comprobantes->firstOrFail();
        $this->assertSame('borrador', $sale->estado);
        $this->assertSame($client->id, $sale->cliente_id);
        $this->assertSame('Cliente Prueba S.R.L.', $sale->datosFiscales->razon_social);
        $this->assertSame('123456789', $sale->datosFiscales->nit);
        $client->datosFiscales()->update([
            'razon_social' => 'Nueva Razón Social S.R.L.',
            'nit' => '999999999',
        ]);
        $this->assertSame('Cliente Prueba S.R.L.', $sale->fresh()->datosFiscales->razon_social);
        $this->assertSame('123456789', $sale->fresh()->datosFiscales->nit);
        $this->assertSame('Nueva Razón Social S.R.L.', $client->fresh()->datosFiscales->razon_social);
        $this->assertSame('Yape', $sale->metodo_pago);
        $this->assertSame($sale->id, $sale->reservas->firstOrFail()->venta_id);
        $this->assertSame('pendiente', $comprobante->estado);
        $this->assertSame($sale->id, $comprobante->venta_id);
        $this->assertNotEmpty($comprobante->imagen);
        $this->assertSame(1, $product->fresh()->stock_reservado);
        Storage::disk('local')->assertExists($comprobante->imagen);
        $this->assertStringEndsWith('.enc', $comprobante->imagen);
        $adminNotification = $admin->notifications()->firstOrFail();
        $this->assertSame('compra_recibida', $adminNotification->data['evento']);
        $this->assertSame($sale->id, $adminNotification->data['venta_id']);
        $technicianNotification = $technician->notifications()->firstOrFail();
        $this->assertSame('compra_recibida', $technicianNotification->data['evento']);
        $this->assertSame($sale->id, $technicianNotification->data['venta_id']);
        $cifrado = Storage::disk('local')->get($comprobante->imagen);
        $this->assertNotSame("\x89PNG\r\n\x1a\n", $cifrado);
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", Crypt::decryptString($cifrado));

        $this->actingAs($admin);
        $this->get(route('admin.comprobantes.imagen', $comprobante))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
        Livewire::test(\App\Livewire\Admin\SaleTable::class)
            ->assertSee('Aprobar')
            ->assertSee('Rechazar');

        $this->actingAs($admin)
            ->patch(route('admin.comprobantes.aprobar', $comprobante))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('confirmada', $sale->fresh()->estado);
        $this->assertSame('confirmada', Reserva::where('venta_id', $sale->id)->value('estado'));
        $this->assertSame('aprobado', $comprobante->fresh()->estado);
        $clientNotification = $clientUser->notifications()->firstOrFail();
        $this->assertSame('compra_aprobada', $clientNotification->data['evento']);
        $this->assertSame(0, $product->fresh()->stock);
        $this->assertSame(0, $product->fresh()->stock_reservado);
        $this->assertDatabaseHas('kardex', [
            'producto_id' => $product->id,
            'venta_id' => $sale->id,
            'tipo_movimiento' => 'salida',
            'cantidad_movimiento' => 1,
        ]);

        $this->actingAs($clientUser)
            ->get(route('cliente.compras.index'))
            ->assertOk()
            ->assertDontSee('¡Tu compra fue aprobada!')
            ->assertSee('Tu compra #'.$sale->id.' fue aprobada.')
            ->assertSee('modalFacturaPendiente')
            ->assertSee('Cliente Prueba S.R.L.')
            ->assertSee('123456789')
            ->assertSee($product->nombre);

        $this->get(route('notification.read', $clientNotification))
            ->assertRedirect(route('cliente.compras.index'));
        $this->actingAs($clientUser->fresh())
            ->get(route('cliente.compras.index'))
            ->assertOk()
            ->assertDontSee('¡Tu compra fue aprobada!')
            ->assertDontSee('Tu compra #'.$sale->id.' fue aprobada.');
    }

    public function test_customer_can_generate_and_download_an_approved_sale_invoice(): void
    {
        Storage::fake('local');
        $clientUser = $this->user('Cliente', 'invoice-client@example.test', 'cliente');
        $this->customer($clientUser);
        $admin = $this->user('Administrador', 'invoice-admin@example.test', 'admin');
        $product = $this->productWithStock();

        $this->actingAs($clientUser)->post(route('cliente.productos.comprar', $product), [
            'comprobante' => UploadedFile::fake()->image('pago.png'),
            'razon_social' => 'Factura Cliente S.R.L.',
            'nit' => '7654321',
        ])->assertRedirect(route('cliente.compras.index'));

        $sale = Venta::with('comprobantes')->firstOrFail();
        $this->actingAs($admin)
            ->patch(route('admin.comprobantes.aprobar', $sale->comprobantes->firstOrFail()))
            ->assertRedirect();

        Pdf::fake();
        $otherClient = $this->user('Otro cliente', 'invoice-other@example.test', 'cliente');
        $this->actingAs($otherClient)
            ->post(route('cliente.compras.facturar', $sale))
            ->assertNotFound();

        $this->actingAs($clientUser)
            ->post(route('cliente.compras.facturar', $sale))
            ->assertOk();

        Pdf::assertRespondedWithPdf(
            fn ($pdf) => $pdf->viewName === 'cliente.factura'
                && $pdf->viewData['venta']->id === $sale->id
        );
        $invoiceHtml = view('cliente.factura', [
            'venta' => $sale->fresh()->load(['cliente.user', 'detalles.producto', 'reservas']),
            'fechaFactura' => now(),
        ])->render();
        $this->assertStringContainsString('Factura Cliente S.R.L.', $invoiceHtml);
        $this->assertStringContainsString('7654321', $invoiceHtml);
        $this->assertNotNull($sale->fresh()->facturada_at);

        $this->get(route('cliente.compras.factura.descargar', $sale))
            ->assertOk();
    }

    public function test_invoice_pdf_layout_renders_multiple_products_and_calculated_total(): void
    {
        $clientUser = $this->user('Cliente PDF', 'invoice-multi@example.test', 'cliente');
        $client = $this->customer($clientUser);
        $sale = Venta::create([
            'user_id' => $clientUser->id,
            'cliente_id' => $client->id,
            'metodo_pago' => 'Yape',
            'fecha' => now(),
            'estado' => 'confirmada',
        ]);
        $sale->datosFiscales()->create([
            'razon_social' => 'Factura Multiproducto S.R.L.',
            'nit' => '44556677',
        ]);

        $firstProduct = $this->productWithStock('PDF-MULTI-1');
        $secondProduct = $this->productWithStock('PDF-MULTI-2');
        $firstProduct->update(['nombre' => 'Equipo principal']);
        $secondProduct->update(['nombre' => 'Accesorio adicional']);
        $sale->detalles()->create([
            'producto_id' => $firstProduct->id,
            'descripcion' => 'Equipo principal',
            'cantidad' => 2,
            'precio_unitario' => '15.00',
            'costo_unitario' => '10.0000',
        ]);
        $sale->detalles()->create([
            'producto_id' => $secondProduct->id,
            'descripcion' => 'Accesorio adicional',
            'cantidad' => 1,
            'precio_unitario' => '42.50',
            'costo_unitario' => '20.0000',
        ]);
        $sale->comprobantes()->create([
            'imagen' => 'comprobantes/pago.pdf.enc',
            'fecha_envio' => now(),
            'estado' => 'aprobado',
        ]);

        Pdf::fake();
        $this->actingAs($clientUser)
            ->post(route('cliente.compras.facturar', $sale))
            ->assertOk();

        Pdf::assertRespondedWithPdf(fn ($pdf) => $pdf->viewName === 'cliente.factura'
            && (float) $pdf->viewData['venta']->total === 72.5);

        $invoiceHtml = view('cliente.factura', [
            'venta' => $sale->fresh()->load(['cliente.user', 'detalles.producto', 'datosFiscales']),
            'fechaFactura' => now(),
        ])->render();

        $this->assertStringContainsString('CRISTIAN Y JOHAN COMPUTERS', $invoiceHtml);
        $this->assertStringContainsString('Factura Multiproducto S.R.L.', $invoiceHtml);
        $this->assertStringContainsString('Equipo principal', $invoiceHtml);
        $this->assertStringContainsString('Accesorio adicional', $invoiceHtml);
        $this->assertStringContainsString('72.50 Bs', $invoiceHtml);
        $this->assertStringContainsString('table-header-group', $invoiceHtml);
    }

    public function test_admin_can_generate_detailed_sale_and_monthly_sales_pdf_reports(): void
    {
        Pdf::fake();

        $clientUser = $this->user('Cliente de reporte', 'sales-report-client@example.test', 'cliente');
        $client = $this->customer($clientUser);
        $admin = $this->user('Administrador', 'sales-report-admin@example.test', 'admin');
        $product = $this->productWithStock('SALES-REPORT-1');
        $month = now()->format('Y-m');
        $sale = Venta::create([
            'user_id' => $clientUser->id,
            'cliente_id' => $client->id,
            'metodo_pago' => 'Transferencia',
            'fecha' => now()->startOfMonth()->addDays(2),
            'estado' => 'confirmada',
        ]);
        $sale->datosFiscales()->create([
            'razon_social' => 'Reporte Cliente S.R.L.',
            'nit' => '12345678',
        ]);
        $sale->detalles()->create([
            'producto_id' => $product->id,
            'descripcion' => 'Producto para reporte',
            'cantidad' => 2,
            'precio_unitario' => '25.00',
            'costo_unitario' => '15.0000',
        ]);
        $sale->comprobantes()->create([
            'imagen' => 'comprobantes/reporte.pdf.enc',
            'fecha_envio' => now(),
            'estado' => 'aprobado',
        ]);
        $sale->historial()->create([
            'id_usuario' => $admin->id,
            'accion' => 'venta_creada',
            'descripcion' => 'Venta registrada para el reporte.',
            'fecha' => now(),
        ]);

        $previousMonthSale = Venta::create([
            'user_id' => $clientUser->id,
            'cliente_id' => $client->id,
            'fecha' => now()->subMonth()->startOfMonth(),
            'estado' => 'anulada',
        ]);
        $previousMonthSale->detalles()->create([
            'producto_id' => $product->id,
            'descripcion' => 'Venta fuera del mes solicitado',
            'cantidad' => 1,
            'precio_unitario' => '99.00',
            'costo_unitario' => '50.0000',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.ventas.pdf', $sale))
            ->assertOk();

        $detailPdf = null;
        Pdf::assertRespondedWithPdf(function ($pdf) use (&$detailPdf): bool {
            if ($pdf->viewName !== 'admin.comercial.reports.venta-detalle') {
                return false;
            }

            $detailPdf = $pdf;

            return true;
        });
        $this->assertSame($sale->id, $detailPdf->viewData['venta']->id);
        $this->assertSame('venta-'.$sale->id.'.pdf', $detailPdf->downloadName);

        $detailHtml = view('admin.comercial.reports.venta-detalle', [
            'venta' => $sale->fresh()->load([
                'cliente.user',
                'usuario',
                'detalles.producto',
                'comprobantes',
                'datosFiscales',
                'historial.usuario',
                'anulador',
                'receptorDevolucion',
            ]),
        ])->render();
        $this->assertStringContainsString('Producto para reporte', $detailHtml);
        $this->assertStringContainsString('Reporte Cliente S.R.L.', $detailHtml);
        $this->assertStringContainsString('50.00 Bs', $detailHtml);
        $this->assertStringContainsString('Venta registrada para el reporte.', $detailHtml);
        $detailPdfBytes = base64_decode(Pdf::view('admin.comercial.reports.venta-detalle', [
            'venta' => $sale->fresh()->load([
                'cliente.user',
                'usuario',
                'detalles.producto',
                'comprobantes',
                'datosFiscales',
                'historial.usuario',
                'anulador',
                'receptorDevolucion',
            ]),
        ])->format('A4')->base64(), true);
        $this->assertIsString($detailPdfBytes);
        $this->assertStringStartsWith('%PDF-', $detailPdfBytes);

        $this->get(route('admin.ventas.pdf', ['venta' => $sale, 'download' => 1]))
            ->assertOk();
        $this->get(route('admin.ventas.reportes.mensual', ['month' => $month, 'download' => 0]))
            ->assertOk();
        $this->get(route('admin.ventas.reportes.mensual', ['month' => $month, 'download' => 1]))
            ->assertOk();

        $monthlyPdf = null;
        Pdf::assertRespondedWithPdf(function ($pdf) use (&$monthlyPdf): bool {
            if ($pdf->viewName !== 'admin.comercial.reports.ventas-mensuales') {
                return false;
            }

            $monthlyPdf = $pdf;

            return true;
        });

        $this->assertSame([$sale->id], $monthlyPdf->viewData['ventas']->modelKeys());
        $this->assertSame('reporte-ventas-'.$month.'.pdf', $monthlyPdf->downloadName);
        $monthlyHtml = view($monthlyPdf->viewName, $monthlyPdf->viewData)->render();
        $this->assertStringContainsString('Producto para reporte', $monthlyHtml);
        $this->assertStringNotContainsString('Venta fuera del mes solicitado', $monthlyHtml);
        $monthlyPdfBytes = base64_decode(Pdf::view($monthlyPdf->viewName, $monthlyPdf->viewData)
            ->format('A4')
            ->base64(), true);
        $this->assertIsString($monthlyPdfBytes);
        $this->assertStringStartsWith('%PDF-', $monthlyPdfBytes);

        $this->get(route('admin.ventas.index'))
            ->assertOk()
            ->assertSee('Generar reporte mensual de ventas')
            ->assertSee('Ver PDF')
            ->assertSee('Descargar');
    }

    public function test_timely_payment_proof_keeps_sale_reserved_and_approvable_after_three_days(): void
    {
        Storage::fake('local');
        $clientUser = $this->user('Cliente', 'expired-purchase@example.test', 'cliente');
        $client = $this->customer($clientUser);
        $admin = $this->user('Administrador', 'expired-admin@example.test', 'admin');
        $product = $this->productWithStock();

        $this->actingAs($clientUser)->post(route('cliente.productos.comprar', $product), [
            'comprobante' => UploadedFile::fake()->image('pago.png'),
        ])->assertRedirect(route('cliente.compras.index'));

        $sale = Venta::with('comprobantes')->firstOrFail();
        $reservation = Reserva::where('venta_id', $sale->id)->firstOrFail();
        $this->travel(3)->days();

        $this->artisan('inventory:release-reservations')->assertExitCode(0);

        $this->assertSame('pendiente', $reservation->fresh()->estado);
        $this->assertSame('borrador', $sale->fresh()->estado);
        $this->assertSame('pendiente', $sale->comprobantes->firstOrFail()->fresh()->estado);
        $this->assertSame(1, $product->fresh()->stock_reservado);

        $this->actingAs($admin)
            ->patch(route('admin.comprobantes.aprobar', $sale->comprobantes->firstOrFail()))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('confirmada', $sale->fresh()->estado);
        $this->assertSame('confirmada', $reservation->fresh()->estado);
        $this->assertSame(0, $product->fresh()->stock);
        $this->assertSame($client->id, $sale->fresh()->cliente_id);
    }

    public function test_expired_reservation_without_payment_proof_releases_stock_and_cancels_sale(): void
    {
        $admin = $this->user('Administrador', 'unpaid-expired-admin@example.test', 'admin');
        $client = $this->user('Cliente', 'unpaid-expired@example.test', 'cliente');
        $product = $this->productWithStock();
        $sale = Venta::create([
            'user_id' => $admin->id,
            'cliente_id' => $this->customer($client)->id,
            'fecha' => now(),
            'estado' => 'borrador',
        ]);
        $reservation = app(InventoryService::class)->reserveProduct($product->id, $client->id, $sale->id);
        $reservation->update(['expires_at' => now()->subMinute()]);

        $this->artisan('inventory:release-reservations')->assertExitCode(0);

        $this->assertSame('expirada', $reservation->fresh()->estado);
        $this->assertSame('anulada', $sale->fresh()->estado);
        $this->assertSame(0, $product->fresh()->stock_reservado);
    }

    public function test_confirmed_whatsapp_reservation_expires_and_releases_stock_without_creating_a_sale(): void
    {
        $clientUser = $this->user('Cliente', 'expired-whatsapp@example.test', 'cliente');
        $this->customer($clientUser);
        $admin = $this->user('Administrador', 'expired-whatsapp-admin@example.test', 'admin');
        $product = $this->productWithStock();

        $this->actingAs($clientUser)
            ->postJson(route('productos.reservar', $product))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->postJson(route('productos.reservar', $product))
            ->assertOk()
            ->assertJsonPath('success', true);

        $reservation = Reserva::firstOrFail();
        $this->assertSame(1, Reserva::count());
        $this->assertSame(0, $product->fresh()->stock_reservado);

        $this->actingAs($admin)
            ->patch(route('admin.reservas.whatsapp.confirm', $reservation))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame(1, $product->fresh()->stock_reservado);

        $reservation->update(['expires_at' => now()->subMinute()]);
        $this->artisan('inventory:release-reservations')->assertExitCode(0);

        $this->assertSame('expirada', $reservation->fresh()->estado);
        $this->assertSame(0, $product->fresh()->stock_reservado);
        $this->assertDatabaseCount('ventas', 0);
    }

    public function test_admin_rejection_releases_stock_and_customer_sees_rejected_status(): void
    {
        Storage::fake('local');
        $clientUser = $this->user('Cliente', 'yape-rejected@example.test', 'cliente');
        $this->customer($clientUser);
        $admin = $this->user('Administrador', 'yape-reject-admin@example.test', 'admin');
        $product = $this->productWithStock();

        $this->actingAs($clientUser)->post(route('cliente.productos.comprar', $product), [
            'comprobante' => UploadedFile::fake()->image('pago.png'),
        ])->assertRedirect(route('cliente.compras.index'));

        $sale = Venta::with('comprobantes')->firstOrFail();
        $comprobante = $sale->comprobantes->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.ventas.show', $sale))
            ->assertOk()
            ->assertSee('Revisión del comprobante')
            ->assertSee('Observaciones del rechazo')
            ->assertSee('Aprobar')
            ->assertSee('Rechazar');

        $this->actingAs($admin)
            ->patch(route('admin.comprobantes.rechazar', $comprobante), [
                'motivo_rechazo' => 'El comprobante no es legible.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('borrador', $sale->fresh()->estado);
        $this->assertSame('rechazado', $comprobante->fresh()->estado);
        $this->assertSame('pendiente', Reserva::where('venta_id', $sale->id)->value('estado'));
        $this->assertSame(1, $product->fresh()->stock_reservado);
        $this->assertSame(1, $product->fresh()->stock);
        $this->assertSame(
            'comprobante_rechazado',
            $clientUser->notifications()->firstOrFail()->data['evento']
        );

        $this->actingAs($clientUser);
        Livewire::test(\App\Livewire\Client\PurchaseTable::class)
            ->assertSee('Rechazado');
    }

    public function test_customer_can_resubmit_after_rejection_even_when_initial_reservation_deadline_passed(): void
    {
        Storage::fake('local');
        $clientUser = $this->user('Cliente', 'late-correction@example.test', 'cliente');
        $this->customer($clientUser);
        $admin = $this->user('Administrador', 'late-correction-admin@example.test', 'admin');
        $product = $this->productWithStock();

        $this->actingAs($clientUser)->post(route('cliente.productos.comprar', $product), [
            'comprobante' => UploadedFile::fake()->image('primer-pago.png'),
        ])->assertRedirect(route('cliente.compras.index'));

        $sale = Venta::with('comprobantes')->firstOrFail();
        $firstProof = $sale->comprobantes->firstOrFail();
        $this->travel(25)->hours();

        $this->actingAs($admin)
            ->patch(route('admin.comprobantes.rechazar', $firstProof), [
                'motivo_rechazo' => 'El comprobante no coincide con el monto.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($clientUser)
            ->post(route('cliente.compras.comprobantes.store', $sale), [
                'comprobante' => UploadedFile::fake()->image('comprobante-corregido.png'),
            ])
            ->assertRedirect(route('cliente.compras.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $sale->comprobantes()->count());
        $this->assertSame('rechazado', $firstProof->fresh()->estado);
        $this->assertSame('pendiente', $sale->comprobantes()->latest('id_comprobante')->firstOrFail()->estado);
        $this->assertSame('pendiente', $sale->reservas()->firstOrFail()->estado);
        $this->assertSame(1, $product->fresh()->stock_reservado);
    }

    public function test_admin_cannot_approve_expired_reservation_when_stock_is_no_longer_available(): void
    {
        Storage::fake('local');
        $clientUser = $this->user('Cliente', 'late-out-of-stock@example.test', 'cliente');
        $this->customer($clientUser);
        $admin = $this->user('Administrador', 'late-out-of-stock-admin@example.test', 'admin');
        $product = $this->productWithStock();

        $this->actingAs($clientUser)->post(route('cliente.productos.comprar', $product), [
            'comprobante' => UploadedFile::fake()->image('pago.png'),
        ])->assertRedirect(route('cliente.compras.index'));

        $sale = Venta::with('comprobantes')->firstOrFail();
        $proof = $sale->comprobantes->firstOrFail();
        $reservation = Reserva::where('venta_id', $sale->id)->firstOrFail();
        $this->assertSame(1, $product->fresh()->stock);
        $reservation->update(['estado' => 'expirada']);
        $product->fresh()->update(['stock' => 0, 'stock_reservado' => 0]);

        $this->actingAs($admin)
            ->patch(route('admin.comprobantes.aprobar', $proof))
            ->assertSessionHasErrors('comprobante');

        $this->assertSame('borrador', $sale->fresh()->estado);
        $this->assertSame('pendiente', $proof->fresh()->estado);
        $this->assertSame('expirada', $reservation->fresh()->estado);
        $this->assertSame(0, Kardex::where('venta_id', $sale->id)->where('tipo_movimiento', 'salida')->count());
    }

    public function test_admin_can_reacquire_stock_before_approving_a_released_reservation(): void
    {
        Storage::fake('local');
        $clientUser = $this->user('Cliente', 'late-available-stock@example.test', 'cliente');
        $this->customer($clientUser);
        $admin = $this->user('Administrador', 'late-available-stock-admin@example.test', 'admin');
        $product = $this->productWithStock();

        $this->actingAs($clientUser)->post(route('cliente.productos.comprar', $product), [
            'comprobante' => UploadedFile::fake()->image('pago.png'),
        ])->assertRedirect(route('cliente.compras.index'));

        $sale = Venta::with('comprobantes')->firstOrFail();
        $proof = $sale->comprobantes->firstOrFail();
        $reservation = Reserva::where('venta_id', $sale->id)->firstOrFail();
        $this->assertSame(1, $product->fresh()->stock);
        $reservation->update(['estado' => 'expirada']);
        $product->fresh()->update(['stock_reservado' => 0]);
        $this->assertSame(0, $product->fresh()->stock_reservado);
        $this->assertSame(1, $product->fresh()->stock_disponible);

        $this->actingAs($admin)
            ->patch(route('admin.comprobantes.aprobar', $proof))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('confirmada', $sale->fresh()->estado);
        $this->assertSame('confirmada', $reservation->fresh()->estado);
        $this->assertSame(0, $product->fresh()->stock);
        $this->assertSame(0, $product->fresh()->stock_reservado);
        $this->assertDatabaseHas('kardex', [
            'venta_id' => $sale->id,
            'tipo_movimiento' => 'salida',
            'cantidad_movimiento' => 1,
        ]);
    }

    public function test_customer_can_send_multiple_individually_tracked_encrypted_receipts_for_one_purchase(): void
    {
        Storage::fake('local');
        $this->assertTrue(Schema::hasColumns('comprobantes', [
            'id_comprobante',
            'venta_id',
            'imagen',
            'fecha_envio',
            'estado',
        ]));

        $clientUser = $this->user('Cliente', 'yape-multiple@example.test', 'cliente');
        $this->customer($clientUser);
        $product = $this->productWithStock();

        $this->actingAs($clientUser)->post(route('cliente.productos.comprar', $product), [
            'comprobante' => UploadedFile::fake()->image('primer-pago.png'),
        ])->assertRedirect(route('cliente.compras.index'));

        $sale = Venta::firstOrFail();
        $firstProof = Comprobante::where('venta_id', $sale->id)->firstOrFail();
        $this->assertSame(1, Comprobante::where('venta_id', $sale->id)->count());
        $this->assertSame(1, $sale->cliente->comprobantes()->count());

        $admin = $this->user('Administrador', 'yape-multiple-admin@example.test', 'admin');
        $this->actingAs($admin)
            ->patch(route('admin.comprobantes.rechazar', $firstProof), [
                'motivo_rechazo' => 'Archivo ilegible.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($clientUser)->post(route('cliente.compras.comprobantes.store', $sale), [
            'comprobante' => UploadedFile::fake()->image('segundo-pago.jpg'),
        ])->assertRedirect(route('cliente.compras.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Comprobante::where('venta_id', $sale->id)->count());
        $this->assertSame('rechazado', $firstProof->fresh()->estado);
        $secondProof = Comprobante::where('venta_id', $sale->id)
            ->where('id_comprobante', '!=', $firstProof->id_comprobante)
            ->firstOrFail();
        $this->assertSame('pendiente', $secondProof->estado);
        $this->assertStringEndsWith('.enc', $secondProof->imagen);

        $this->actingAs($this->user('Otro cliente', 'yape-intruder@example.test', 'cliente'));
        $this->post(route('cliente.compras.comprobantes.store', $sale), [
            'comprobante' => UploadedFile::fake()->image('no-autorizado.jpg'),
        ])->assertNotFound();
    }

    public function test_admin_can_edit_multiple_product_lines_and_cancel_confirmed_sale_with_stock_reversal(): void
    {
        Storage::fake('local');
        $clientUser = $this->user('Cliente', 'sale-edit-client@example.test', 'cliente');
        $this->customer($clientUser);
        $admin = $this->user('Administrador', 'sale-edit-admin@example.test', 'admin');
        $firstProduct = $this->productWithStock('EDIT-SERIE-1');
        app(InventoryService::class)->registerEntry($firstProduct->id, 1, 70, ['EDIT-SERIE-2']);
        $secondProduct = $this->productWithStock('EDIT-SERIE-3');

        $this->actingAs($clientUser)->post(route('cliente.productos.comprar', $firstProduct), [
            'comprobante' => UploadedFile::fake()->image('pago.png'),
        ])->assertRedirect(route('cliente.compras.index'));
        $sale = Venta::firstOrFail();
        $firstProduct->update(['precio' => 150]);

        $this->actingAs($admin)
            ->get(route('admin.ventas.show', $sale))
            ->assertOk()
            ->assertSee('Comprobantes')
            ->assertSee('sale-proof-thumbnail-button', false)
            ->assertSee('verImagenGrande', false)
            ->assertSee(route('admin.comprobantes.imagen', $sale->comprobantes->first()), false)
            ->assertSee('Historial');
        $this->get(route('admin.ventas.edit', $sale))
            ->assertOk()
            ->assertSee('Agregar producto')
            ->assertSee('Precio registrado en la venta');
        $this->get(route('admin.ventas.historial', $sale))->assertOk();

        $this->actingAs($admin)->put(route('admin.ventas.update', $sale), [
            'detalles' => [
                ['producto_id' => $firstProduct->id, 'cantidad' => 2],
                ['producto_id' => $secondProduct->id, 'cantidad' => 1],
            ],
            'observaciones' => 'Cantidad corregida por administración.',
        ])->assertRedirect(route('admin.ventas.show', $sale))
            ->assertSessionHasNoErrors();

        $sale->refresh()->load('detalles');
        $this->assertSame(2, $sale->detalles->where('producto_id', $firstProduct->id)->first()->cantidad);
        $this->assertSame(1, $sale->detalles->where('producto_id', $secondProduct->id)->first()->cantidad);
        $this->assertSame('300.00', $sale->total);
        $this->assertSame(2, $firstProduct->fresh()->stock_reservado);
        $this->assertSame(1, $secondProduct->fresh()->stock_reservado);
        $this->assertDatabaseHas('historial_ventas', [
            'venta_id' => $sale->id,
            'accion' => 'venta_modificada',
        ]);

        $proof = $sale->comprobantes()->firstOrFail();
        $this->patch(route('admin.comprobantes.aprobar', $proof))
            ->assertSessionHas('success');

        $this->assertSame(0, $firstProduct->fresh()->stock);
        $this->assertSame(0, $secondProduct->fresh()->stock);
        $this->assertDatabaseHas('kardex', [
            'venta_id' => $sale->id,
            'producto_id' => $firstProduct->id,
            'tipo_movimiento' => 'salida',
            'cantidad_movimiento' => 2,
        ]);

        $this->patch(route('admin.ventas.anular', $sale), [
            'motivo_anulacion' => 'error_registro',
            'observaciones_anulacion' => 'Se corrigió y luego se anuló la operación de prueba.',
        ])->assertRedirect(route('admin.ventas.show', $sale))
            ->assertSessionHas('success');

        $this->assertSame('anulada', $sale->fresh()->estado);
        $this->assertSame('pendiente', $sale->fresh()->reembolso_estado);
        $this->assertSame(2, $firstProduct->fresh()->stock);
        $this->assertSame(1, $secondProduct->fresh()->stock);
        $this->assertSame(0, ProductoItem::where('venta_id', $sale->id)->count());
        $this->assertDatabaseHas('kardex', [
            'venta_id' => $sale->id,
            'producto_id' => $firstProduct->id,
            'tipo_movimiento' => 'entrada',
            'cantidad_movimiento' => 2,
        ]);
        $this->assertDatabaseHas('historial_ventas', [
            'venta_id' => $sale->id,
            'accion' => 'venta_anulada',
        ]);
    }

    public function test_admin_cancellation_of_review_sale_releases_reservation_and_preserves_receipt_history(): void
    {
        Storage::fake('local');
        $clientUser = $this->user('Cliente', 'sale-cancel-client@example.test', 'cliente');
        $this->customer($clientUser);
        $admin = $this->user('Administrador', 'sale-cancel-admin@example.test', 'admin');
        $product = $this->productWithStock('CANCEL-SERIE-1');

        $this->actingAs($clientUser)->post(route('cliente.productos.comprar', $product), [
            'comprobante' => UploadedFile::fake()->image('pago.png'),
        ])->assertRedirect(route('cliente.compras.index'));
        $sale = Venta::with('comprobantes')->firstOrFail();
        $proof = $sale->comprobantes->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.ventas.anular', $sale), [
            'motivo_anulacion' => 'solicitud_cliente',
            'observaciones_anulacion' => 'Cancelación solicitada por el cliente.',
        ])->assertSessionHas('success');

        $this->assertSame('anulada', $sale->fresh()->estado);
        $this->assertSame('expirada', $sale->reservas()->firstOrFail()->estado);
        $this->assertSame(0, $product->fresh()->stock_reservado);
        $this->assertSame('rechazado', $proof->fresh()->estado);
        $this->assertStringContainsString('La venta fue anulada', $proof->fresh()->motivo_rechazo);
        $this->assertSame(1, $sale->comprobantes()->count());
        $this->actingAs($clientUser)
            ->get(route('cliente.compras.index'))
            ->assertOk()
            ->assertSee('Solicitud del cliente')
            ->assertSee('La venta fue anulada');

        $this->actingAs($admin)->patch(route('admin.ventas.anular', $sale), [
            'motivo_anulacion' => 'otro',
            'observaciones_anulacion' => 'Segundo intento inválido.',
        ])->assertSessionHasErrors('venta');

        $this->assertSame(0, $product->fresh()->stock_reservado);
        $this->assertSame(1, HistorialVenta::where('venta_id', $sale->id)
            ->where('accion', 'venta_anulada')
            ->count());
    }

    public function test_admin_can_cancel_pending_sale_without_receipt_without_creating_kardex_reversal(): void
    {
        $admin = $this->user('Administrador', 'pending-cancel-admin@example.test', 'admin');
        $clientUser = $this->user('Cliente', 'pending-cancel-client@example.test', 'cliente');
        $client = $this->customer($clientUser);
        $product = $this->productWithStock('PENDING-CANCEL-SERIE-1');
        $sale = Venta::create([
            'user_id' => $clientUser->id,
            'cliente_id' => $client->id,
            'fecha' => now(),
            'estado' => 'borrador',
        ]);
        $sale->detalles()->create([
            'producto_id' => $product->id,
            'descripcion' => $product->nombre,
            'cantidad' => 1,
            'precio_unitario' => $product->precio,
            'costo_unitario' => 60,
        ]);
        app(InventoryService::class)->reserveProduct($product->id, $clientUser->id, $sale->id);

        $this->actingAs($admin)->patch(route('admin.ventas.anular', $sale), [
            'motivo_anulacion' => 'solicitud_cliente',
        ])->assertSessionHas('success');

        $this->assertSame('anulada', $sale->fresh()->estado);
        $this->assertSame(0, $product->fresh()->stock_reservado);
        $this->assertSame(1, $product->fresh()->stock);
        $this->assertSame(0, Kardex::where('venta_id', $sale->id)->count());
        $this->assertSame('expirada', $sale->reservas()->firstOrFail()->estado);
    }

    public function test_admin_cannot_cancel_delivered_sale_and_client_cannot_access_admin_sale_actions(): void
    {
        Storage::fake('local');
        $clientUser = $this->user('Cliente', 'delivered-sale-client@example.test', 'cliente');
        $this->customer($clientUser);
        $admin = $this->user('Administrador', 'delivered-sale-admin@example.test', 'admin');
        $product = $this->productWithStock('DELIVERED-SERIE-1');

        $this->actingAs($clientUser)->post(route('cliente.productos.comprar', $product), [
            'comprobante' => UploadedFile::fake()->image('pago.png'),
        ])->assertRedirect(route('cliente.compras.index'));
        $sale = Venta::with('comprobantes')->firstOrFail();
        $proof = $sale->comprobantes->firstOrFail();

        $this->actingAs($clientUser)
            ->get(route('admin.ventas.show', $sale))
            ->assertForbidden();
        $this->patch(route('admin.ventas.anular', $sale), [
            'motivo_anulacion' => 'solicitud_cliente',
        ])->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('admin.comprobantes.aprobar', $proof))
            ->assertSessionHas('success');
        $this->patch(route('admin.ventas.entregada', $sale))->assertSessionHas('success');
        $this->patch(route('admin.ventas.anular', $sale), [
            'motivo_anulacion' => 'solicitud_cliente',
        ])->assertSessionHasErrors('venta');

        $this->assertSame('confirmada', $sale->fresh()->estado);
        $this->assertNotNull($sale->fresh()->entregada_at);
        $this->assertSame(0, $product->fresh()->stock);
        $this->assertSame(1, Kardex::where('venta_id', $sale->id)
            ->where('tipo_movimiento', 'salida')
            ->count());

        $this->patch(route('admin.ventas.devolver', $sale), [
            'observaciones_devolucion' => 'Producto recibido íntegro.',
        ])->assertSessionHas('success');
        $this->assertNotNull($sale->fresh()->devuelta_at);
        $this->assertSame(1, $product->fresh()->stock);
        $this->assertDatabaseHas('kardex', [
            'venta_id' => $sale->id,
            'producto_id' => $product->id,
            'tipo_movimiento' => 'entrada',
            'cantidad_movimiento' => 1,
        ]);
        $this->patch(route('admin.ventas.devolver', $sale), [
            'observaciones_devolucion' => 'Intento duplicado.',
        ])->assertSessionHasErrors('venta');

        $this->assertSame('pendiente', $sale->fresh()->reembolso_estado);
        $this->patch(route('admin.ventas.reembolso', $sale), [
            'reembolso_observaciones' => 'Reembolso realizado al cliente.',
        ])->assertSessionHas('success');
        $this->assertSame('procesado', $sale->fresh()->reembolso_estado);
    }

    public function test_sales_management_migration_can_resume_when_its_schema_is_already_present(): void
    {
        $migration = require base_path('database/migrations/2026_11_10_000002_add_sales_management_and_audit.php');
        $migration->up();

        $this->assertTrue(Schema::hasColumns('ventas', [
            'anulado_at',
            'anulado_por',
            'devuelta_at',
            'devuelta_por',
            'entregada_at',
            'reembolso_estado',
        ]));
        $this->assertTrue(Schema::hasColumn('reservas', 'cantidad'));
        $this->assertTrue(Schema::hasColumn('comprobantes', 'motivo_rechazo'));
        $this->assertTrue(Schema::hasTable('historial_ventas'));
    }
}
