<?php

namespace App\Http\Controllers;

use App\Models\Compra;
use App\Models\Cliente;
use App\Models\Comprobante;
use App\Models\DetalleVenta;
use App\Models\HistorialVenta;
use App\Models\Producto;
use App\Models\ProductoItem;
use App\Models\Reserva;
use App\Models\Venta;
use App\Models\User;
use App\Notifications\CompraActualizada;
use App\Services\ComprobanteService;
use App\Services\InventoryService;
use App\Services\SaleManagementService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Browsershot\Browsershot;
use Spatie\LaravelPdf\Facades\Pdf as LaravelPdf;

class ComercialController extends Controller
{
    public function compras()
    {
        return view('admin.comercial.compras');
    }

    public function crearCompra()
    {
        $productos = Producto::orderBy('nombre')->get(['id', 'nombre', 'marca']);

        return view('admin.comercial.crear-compra', compact('productos'));
    }

    public function detalleCompra(Compra $compra)
    {
        $compra->load(['usuario', 'detalles.producto']);
        $total = round($compra->detalles->sum(
            fn ($detalle) => $detalle->cantidad_compra * (float) $detalle->costo_compra
        ), 2);
        $cantidadProductos = $compra->detalles->count();
        $totalUnidades = (int) $compra->detalles->sum('cantidad_compra');

        return view('admin.comercial.compra-detalle', compact(
            'compra',
            'total',
            'cantidadProductos',
            'totalUnidades'
        ));
    }

    public function guardarCompra(Request $request, InventoryService $inventoryService)
    {
        $datos = $request->validate([
            'razon_social' => 'required|string|max:255',
            'nit' => 'nullable|string|max:30',
            'fecha' => 'required|date',
            'detalles' => 'required|array|min:1',
            'detalles.*.producto_id' => 'required|exists:productos,id',
            'detalles.*.cantidad_compra' => 'required|integer|min:1',
            'detalles.*.costo_compra' => 'required|numeric|min:0',
            'detalles.*.seriales' => 'required|string',
        ]);

        $detalles = [];
        $seriales = [];

        foreach ($datos['detalles'] as $indice => $detalle) {
            $series = array_values(array_filter(array_map(
                'trim',
                preg_split('/\R/u', $detalle['seriales']) ?: []
            ), static fn ($serie) => $serie !== ''));

            if (count($series) !== (int) $detalle['cantidad_compra']) {
                throw ValidationException::withMessages([
                    "detalles.{$indice}.seriales" => 'Ingresa un número de serie por cada unidad comprada.',
                ]);
            }

            $detalles[] = [
                'producto_id' => (int) $detalle['producto_id'],
                'cantidad' => (int) $detalle['cantidad_compra'],
                'costo' => (float) $detalle['costo_compra'],
                'seriales' => $series,
            ];
            $seriales = array_merge($seriales, $series);
        }

        if (
            count(array_unique($seriales)) !== count($seriales)
            || ProductoItem::whereIn('numero_serie', $seriales)->exists()
        ) {
            throw ValidationException::withMessages([
                'detalles' => 'Cada número de serie debe ser único y no estar registrado previamente.',
            ]);
        }

        DB::transaction(function () use ($datos, $detalles, $inventoryService): void {
            $compra = Compra::create([
                'user_id' => auth()->id(),
                'razon_social' => $datos['razon_social'],
                'nit' => $datos['nit'] ?? null,
                'fecha' => $datos['fecha'],
                'estado' => 'borrador',
            ]);

            foreach ($detalles as $detalle) {
                $inventoryService->registerEntry(
                    $detalle['producto_id'],
                    $detalle['cantidad'],
                    $detalle['costo'],
                    $detalle['seriales'],
                    $compra->id
                );
            }
        });

        return redirect()->route('admin.compras.index')
            ->with('success', 'Compra del proveedor registrada y stock actualizado.');
    }

    public function ventas()
    {
        $isTechnician = auth()->user()->hasRole('tecnico');
        if ($isTechnician) {
            $visibleSales = $this->technicianVisibleSalesQuery(auth()->user());
            $ventasPendientes = (clone $visibleSales)->where('estado', 'borrador')->count();
            $ventasConfirmadas = (clone $visibleSales)->where('estado', 'confirmada')->whereNull('devuelta_at')->count();
            $ventasAnuladas = 0;
            $ingresosConfirmados = DB::query()
                ->fromSub(
                    (clone $visibleSales)->withTotal()
                        ->where('estado', 'confirmada')->whereNull('devuelta_at'),
                    'ventas_con_total'
                )
                ->sum('total');
        } else {
            $ventasPendientes = Venta::where('estado', 'borrador')->count();
            $ventasConfirmadas = Venta::where('estado', 'confirmada')->whereNull('devuelta_at')->count();
            $ventasAnuladas = Venta::where('estado', 'anulada')->count();
            $ingresosConfirmados = DB::query()
                ->fromSub(
                    Venta::query()->withTotal()->where('estado', 'confirmada')->whereNull('devuelta_at'),
                    'ventas_con_total'
                )
                ->sum('total');
        }

        return view('admin.comercial.ventas', compact(
            'isTechnician',
            'ventasPendientes',
            'ventasConfirmadas',
            'ventasAnuladas',
            'ingresosConfirmados'
        ));
    }

    public function crearVentaTecnico(Request $request)
    {
        abort_unless($request->user()->hasRole('tecnico'), 403);

        $clientes = Cliente::query()
            ->whereHas('user', fn ($query) => $query->whereHas('roles', fn ($roles) => $roles->where('name', 'cliente')))
            ->with(['user:id,name,email', 'datosFiscales'])
            ->orderBy('nombre')
            ->get();
        $productos = Producto::query()
            ->whereColumn('stock', '>', 'stock_reservado')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'marca', 'precio', 'stock', 'stock_reservado']);
        $selectedClienteId = $request->query('cliente_id');

        return view('admin.comercial.crear-venta-tecnico', compact('clientes', 'productos', 'selectedClienteId'));
    }

    public function registrarVentaTecnico(Request $request, InventoryService $inventoryService)
    {
        abort_unless($request->user()->hasRole('tecnico'), 403);

        $data = $request->validate([
            'cliente_id' => [
                'nullable',
                Rule::exists('clientes', 'id')->where(
                    fn ($query) => $query->whereIn('user_id', User::role('cliente')->select('id'))
                ),
            ],
            'metodo_pago' => 'required|in:Efectivo,QR',
            'razon_social' => 'nullable|string|max:255',
            'nit' => 'nullable|string|max:30',
            'detalles' => 'required|array|min:1|max:50',
            'detalles.*.producto_id' => 'required|integer|distinct|exists:productos,id',
            'detalles.*.cantidad' => 'required|integer|min:1|max:100',
        ]);

        $cliente = ! empty($data['cliente_id'])
            ? Cliente::with(['user', 'datosFiscales'])->findOrFail($data['cliente_id'])
            : null;
        $venta = DB::transaction(function () use ($data, $cliente, $inventoryService, $request): Venta {
            $productIds = collect($data['detalles'])->pluck('producto_id')->map(fn ($id) => (int) $id);
            $productos = Producto::whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $reservas = [];
            $venta = Venta::create([
                'user_id' => $cliente?->user_id ?? $request->user()->id,
                'cliente_id' => $cliente?->id,
                'fecha' => now(),
                'estado' => 'borrador',
                'metodo_pago' => $data['metodo_pago'],
            ]);

            foreach ($data['detalles'] as $detail) {
                $producto = $productos->get((int) $detail['producto_id']);
                $cantidad = (int) $detail['cantidad'];
                if (! $producto || $producto->stock_disponible < $cantidad) {
                    throw ValidationException::withMessages([
                        'detalles' => 'No hay stock suficiente para uno o más productos seleccionados.',
                    ]);
                }

                DetalleVenta::create([
                    'venta_id' => $venta->id,
                    'producto_id' => $producto->id,
                    'descripcion' => $producto->nombre,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $producto->precio,
                ]);
                $reservas[] = $inventoryService->reserveProduct(
                    $producto->id,
                    $cliente?->user_id ?? $request->user()->id,
                    $venta->id,
                    $cantidad
                );
            }

            $razonSocial = trim((string) ($data['razon_social'] ?? ''))
                ?: $cliente?->datosFiscales?->razon_social
                ?: ($cliente ? trim($cliente->nombre.' '.$cliente->apellido_paterno) : 'S/N');
            $nit = trim((string) ($data['nit'] ?? ''))
                ?: $cliente?->datosFiscales?->nit
                ?: ($cliente ? 'S/N' : 'S/N');
            $venta->datosFiscales()->create([
                'razon_social' => $razonSocial,
                'nit' => $nit,
            ]);

            $inventoryService->confirmSale($reservas[0]->id, [], $venta->id);
            HistorialVenta::create([
                'venta_id' => $venta->id,
                'id_usuario' => $request->user()->id,
                'accion' => 'venta_presencial_registrada',
                'descripcion' => 'Venta presencial registrada y confirmada por el técnico.',
            ]);

            return $venta->refresh();
        });

        return redirect()->route('tecnico.ventas.show', $venta)
            ->with('success', 'Venta presencial registrada y stock actualizado.');
    }

    public function detalleVenta(Venta $venta)
    {
        $this->authorizeTechnicianSale($venta);
        $venta->load([
            'cliente.user',
            'usuario',
            'detalles.producto',
            'comprobantes',
            'reservas.producto',
            'datosFiscales',
            'historial.usuario',
            'anulador',
        ]);

        return view('admin.comercial.venta-detalle', compact('venta'));
    }

    private function technicianVisibleSalesQuery(User $user)
    {
        return Venta::query()->where(function ($sales) use ($user): void {
            $sales->whereHas('historial', fn ($history) => $history
                ->where('id_usuario', $user->id)
                ->whereIn('accion', [
                    'venta_creada',
                    'venta_presencial_registrada',
                    'comprobante_aprobado',
                    'comprobante_rechazado',
                ]))
                ->orWhere(function ($pending): void {
                    $pending->where('estado', 'borrador')
                        ->whereNotNull('cliente_id')
                        ->whereHas('comprobantes', fn ($proofs) => $proofs->where('estado', 'pendiente'));
                });
        });
    }

    private function technicianCreatedSale(Venta $venta, User $user): bool
    {
        return $venta->historial()
            ->where('id_usuario', $user->id)
            ->whereIn('accion', ['venta_creada', 'venta_presencial_registrada'])
            ->exists();
    }

    private function technicianReviewedSale(Venta $venta, User $user): bool
    {
        return $venta->historial()
            ->where('id_usuario', $user->id)
            ->where('accion', 'comprobante_aprobado')
            ->exists();
    }

    private function authorizeTechnicianSale(Venta $venta): void
    {
        $user = auth()->user();
        abort_unless($user->hasAnyRole(['admin', 'tecnico']), 404);
        if ($user->hasRole('admin')) {
            return;
        }

        $createdOrHandled = $venta->historial()
            ->where('id_usuario', $user->id)
            ->whereIn('accion', [
                'venta_creada',
                'venta_presencial_registrada',
                'comprobante_aprobado',
                'comprobante_rechazado',
            ])
            ->exists();
        $hasPendingProof = $venta->estado === 'borrador'
            && $venta->cliente_id !== null
            && $venta->comprobantes()->where('estado', 'pendiente')->exists();

        abort_unless($createdOrHandled || $hasPendingProof, 404);
    }

    private function authorizeTechnicianProofAction(Comprobante $comprobante): void
    {
        $user = auth()->user();
        abort_unless($user->hasAnyRole(['admin', 'tecnico']), 404);
        if ($user->hasRole('admin')) {
            return;
        }

        $venta = Venta::findOrFail($comprobante->venta_id);
        abort_unless(
            $venta->estado === 'borrador'
                && $comprobante->estado === 'pendiente'
                && $venta->cliente_id !== null
                && ! $this->technicianCreatedSale($venta, $user),
            404
        );
    }

    private function notifyProofStaff(Venta $venta, string $mensaje, string $evento): void
    {
        $admins = User::whereHas('roles', fn ($query) => $query->where('name', 'admin'))
            ->whereKeyNot(auth()->id())
            ->get();
        Notification::send(
            $admins,
            new CompraActualizada($mensaje, route('admin.ventas.show', $venta), $venta->id, $evento)
        );

        $technicians = User::whereHas('roles', fn ($query) => $query->where('name', 'tecnico'))
            ->whereKeyNot(auth()->id())
            ->get();
        Notification::send(
            $technicians,
            new CompraActualizada($mensaje, route('tecnico.ventas.show', $venta), $venta->id, $evento)
        );
    }

    public function reporteVentaPdf(Request $request, Venta $venta)
    {
        $venta->load([
            'cliente.user',
            'usuario',
            'detalles.producto',
            'comprobantes',
            'reservas.producto',
            'datosFiscales',
            'historial.usuario',
            'anulador',
            'receptorDevolucion',
        ]);

        $nombreArchivo = 'venta-'.$venta->id.'.pdf';
        $pdf = LaravelPdf::view('admin.comercial.reports.venta-detalle', compact('venta'))
            ->format('A4')
            ->margins(12, 12, 12, 12);

        return $request->boolean('download')
            ? $pdf->download($nombreArchivo)->toResponse($request)
            : $pdf->inline($nombreArchivo)->toResponse($request);
    }

    public function reporteVentasMensuales(Request $request)
    {
        $datos = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
            'download' => ['sometimes', 'boolean'],
        ]);

        $periodo = Carbon::createFromFormat('!Y-m', $datos['month']);
        $inicio = $periodo->copy()->startOfMonth();
        $finExclusivo = $inicio->copy()->addMonth();
        $ventas = Venta::query()
            ->withTotal()
            ->with([
                'cliente.user',
                'usuario',
                'detalles.producto',
                'comprobantes',
                'datosFiscales',
            ])
            ->where('fecha', '>=', $inicio)
            ->where('fecha', '<', $finExclusivo)
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();

        $resumen = [
            'total' => $ventas->count(),
            'confirmadas' => $ventas->where('estado', 'confirmada')->count(),
            'pendientes' => $ventas->where('estado', 'borrador')->count(),
            'anuladas' => $ventas->where('estado', 'anulada')->count(),
            'devueltas' => $ventas->whereNotNull('devuelta_at')->count(),
            'ingresosConfirmados' => $ventas
                ->filter(fn (Venta $venta) => $venta->estado === 'confirmada' && $venta->devuelta_at === null)
                ->sum(fn (Venta $venta) => (float) $venta->total),
        ];
        $nombreArchivo = 'reporte-ventas-'.$inicio->format('Y-m').'.pdf';
        $pdf = LaravelPdf::view('admin.comercial.reports.ventas-mensuales', compact(
            'ventas',
            'resumen',
            'inicio',
            'finExclusivo'
        ))
            ->format('A4')
            ->margins(12, 12, 12, 12);

        return ($datos['download'] ?? false)
            ? $pdf->download($nombreArchivo)->toResponse($request)
            : $pdf->inline($nombreArchivo)->toResponse($request);
    }

    public function editarVenta(Venta $venta)
    {
        abort_unless($venta->estado === 'borrador', 404);
        $venta->load(['detalles.producto', 'reservas']);
        $productos = Producto::orderBy('nombre')->get();

        return view('admin.comercial.editar-venta', compact('venta', 'productos'));
    }

    public function actualizarVenta(Request $request, Venta $venta, SaleManagementService $sales)
    {
        $data = $request->validate([
            'detalles' => 'required|array|min:1',
            'detalles.*.producto_id' => 'required|integer|distinct|exists:productos,id',
            'detalles.*.cantidad' => 'required|integer|min:1',
            'observaciones' => 'nullable|string|max:5000',
        ]);

        $sales->edit($venta, $data);

        return redirect()->route('admin.ventas.show', $venta)
            ->with('success', 'La venta y sus reservas fueron actualizadas.');
    }

    public function anularVenta(Request $request, Venta $venta, SaleManagementService $sales)
    {
        $data = $request->validate([
            'motivo_anulacion' => 'required|in:solicitud_cliente,comprobante_invalido,sin_disponibilidad,reserva_vencida,error_registro,otro',
            'observaciones_anulacion' => 'nullable|string|max:5000|required_if:motivo_anulacion,otro',
        ]);

        $sales->cancel($venta, $data['motivo_anulacion'], $data['observaciones_anulacion'] ?? null);
        $venta->refresh()->load('cliente.user');
        $motivo = match ($venta->motivo_anulacion) {
            'solicitud_cliente' => 'solicitud del cliente',
            'comprobante_invalido' => 'comprobante de pago inválido',
            'sin_disponibilidad' => 'producto sin disponibilidad',
            'reserva_vencida' => 'reserva vencida',
            'error_registro' => 'error en el registro de la venta',
            default => $venta->observaciones_anulacion ?: 'otro motivo',
        };
        $venta->cliente?->user?->notify(new CompraActualizada(
            "Tu compra #{$venta->id} fue anulada por el administrador. Motivo: {$motivo}.",
            route('cliente.compras.index'),
            $venta->id,
            'compra_anulada'
        ));

        return redirect()->route('admin.ventas.show', $venta)
            ->with('success', 'La venta fue anulada y el inventario se actualizó.');
    }

    public function marcarVentaEntregada(Venta $venta, SaleManagementService $sales)
    {
        $sales->markDelivered($venta);

        return back()->with('success', 'La entrega de la venta quedó registrada.');
    }

    public function devolverVenta(Request $request, Venta $venta, SaleManagementService $sales)
    {
        $data = $request->validate([
            'observaciones_devolucion' => 'required|string|max:5000',
        ]);
        $sales->returnDeliveredSale($venta, $data['observaciones_devolucion']);

        return back()->with('success', 'La devolución quedó registrada y el inventario fue actualizado.');
    }

    public function registrarReembolso(Request $request, Venta $venta, SaleManagementService $sales)
    {
        $data = $request->validate([
            'reembolso_observaciones' => 'required|string|max:5000',
        ]);
        $sales->markRefundProcessed($venta, $data['reembolso_observaciones']);

        return back()->with('success', 'El reembolso quedó registrado como procesado.');
    }

    public function historialVenta(Venta $venta)
    {
        $venta->load(['historial.usuario']);

        return view('admin.comercial.venta-historial', compact('venta'));
    }

    public function aprobarComprobante(Comprobante $comprobante, InventoryService $inventoryService)
    {
        $this->authorizeTechnicianProofAction($comprobante);
        $ventaId = $comprobante->venta_id;
        DB::transaction(function () use ($comprobante, $inventoryService, $ventaId): void {
            $venta = Venta::whereKey($ventaId)->lockForUpdate()->firstOrFail();
            $comprobante = Comprobante::whereKey($comprobante->id_comprobante)->lockForUpdate()->firstOrFail();
            $reserva = Reserva::where('venta_id', $venta->id)
                ->whereIn('estado', ['pendiente', 'expirada'])
                ->orderBy('producto_id')
                ->lockForUpdate()
                ->first();

            if (
                $comprobante->estado !== 'pendiente'
                || $venta->estado !== 'borrador'
                || $venta->cliente_id === null
                || $reserva === null
            ) {
                throw ValidationException::withMessages([
                    'comprobante' => 'Este comprobante ya fue atendido o la venta ya no puede continuar.',
                ]);
            }

            $inventoryService->confirmSale($reserva->id, [], $venta->id);
            $comprobante->update(['estado' => 'aprobado']);
            $comprobante->update(['motivo_rechazo' => null]);
            $otherPendingProofs = $venta->comprobantes()
                ->where('id_comprobante', '!=', $comprobante->id_comprobante)
                ->where('estado', 'pendiente')
                ->orderBy('id_comprobante')
                ->lockForUpdate()
                ->get();
            foreach ($otherPendingProofs as $otherProof) {
                $otherProof->update([
                    'estado' => 'rechazado',
                    'motivo_rechazo' => 'La venta fue confirmada con otro comprobante.',
                ]);
                \App\Models\HistorialVenta::create([
                    'venta_id' => $venta->id,
                    'id_usuario' => auth()->id(),
                    'accion' => 'comprobante_rechazado',
                    'descripcion' => "Comprobante #{$otherProof->id_comprobante} invalidado al aprobar otro comprobante.",
                ]);
            }
            \App\Models\HistorialVenta::create([
                'venta_id' => $venta->id,
                'id_usuario' => auth()->id(),
                'accion' => 'comprobante_aprobado',
                'descripcion' => "Comprobante #{$comprobante->id_comprobante} aprobado.",
            ]);
        });

        $venta = Venta::with('cliente.user')->findOrFail($ventaId);
        $venta->cliente?->user?->notify(new CompraActualizada(
            "Tu compra #{$venta->id} fue aprobada. Ya puedes revisar y generar tu factura.",
            route('cliente.compras.index'),
            $venta->id,
            'compra_aprobada'
        ));
        $this->notifyProofStaff(
            $venta,
            "El comprobante de la compra #{$venta->id} fue aprobado.",
            'compra_aprobada'
        );

        return back()->with('success', 'Comprobante aprobado y compra confirmada.');
    }

    public function rechazarComprobante(Request $request, Comprobante $comprobante)
    {
        $this->authorizeTechnicianProofAction($comprobante);
        $data = $request->validate([
            'motivo_rechazo' => 'required|string|max:2000',
        ]);
        $ventaId = $comprobante->venta_id;
        DB::transaction(function () use ($comprobante, $ventaId, $data): void {
            $venta = Venta::whereKey($ventaId)->lockForUpdate()->firstOrFail();
            $comprobante = Comprobante::whereKey($comprobante->id_comprobante)->lockForUpdate()->firstOrFail();

            if ($comprobante->estado !== 'pendiente' || $venta->estado !== 'borrador') {
                throw ValidationException::withMessages([
                    'comprobante' => 'Este comprobante ya fue atendido.',
                ]);
            }

            $comprobante->update([
                'estado' => 'rechazado',
                'motivo_rechazo' => $data['motivo_rechazo'],
            ]);
            \App\Models\HistorialVenta::create([
                'venta_id' => $venta->id,
                'id_usuario' => auth()->id(),
                'accion' => 'comprobante_rechazado',
                'descripcion' => "Comprobante #{$comprobante->id_comprobante} rechazado: {$data['motivo_rechazo']}",
            ]);
        });

        $venta = Venta::with('cliente.user')->findOrFail($ventaId);
        $venta->cliente?->user?->notify(new CompraActualizada(
            "El comprobante de tu compra #{$venta->id} fue rechazado. Motivo: {$data['motivo_rechazo']}. Puedes enviar uno nuevo desde Mis compras.",
            route('cliente.compras.index'),
            $venta->id,
            'comprobante_rechazado'
        ));
        $this->notifyProofStaff(
            $venta,
            "El comprobante de la compra #{$venta->id} fue rechazado. Motivo: {$data['motivo_rechazo']}",
            'comprobante_rechazado'
        );

        return back()->with('success', 'Comprobante rechazado. El cliente puede enviar otro para esta compra.');
    }

    public function verComprobante(Comprobante $comprobante, ComprobanteService $comprobanteService)
    {
        $venta = Venta::findOrFail($comprobante->venta_id);
        $this->authorizeTechnicianSale($venta);
        abort_unless(Storage::disk('local')->exists($comprobante->imagen), 404);

        $contenido = $comprobanteService->decrypt($comprobante->imagen);
        if (! preg_match('/\.(jpg|jpeg|png|pdf)\.enc$/i', $comprobante->imagen, $extension)) {
            abort(404);
        }

        $mime = match (strtolower($extension[1])) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'pdf' => 'application/pdf',
        };

        return response($contenido, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="comprobante-'.Str::uuid().'.'.strtolower($extension[1]).'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function kardex()
    {
        return view('admin.comercial.kardex');
    }

    public function comprasCliente()
    {
        $facturaPendiente = Venta::query()
            ->with(['cliente.user', 'detalles.producto', 'comprobantes', 'datosFiscales'])
            ->where('cliente_id', auth()->user()->cliente?->id ?? 0)
            ->where('estado', 'confirmada')
            ->whereNull('devuelta_at')
            ->whereNull('facturada_at')
            ->whereHas('comprobantes', fn ($query) => $query->where('estado', 'aprobado'))
            ->latest('fecha')
            ->first();

        return view('cliente.compras', compact('facturaPendiente'));
    }

    public function generarFactura(Request $request, Venta $venta)
    {
        $user = $request->user();
        $isTechnician = $user->hasRole('tecnico');
        if ($isTechnician) {
            $this->authorizeTechnicianSale($venta);
            abort_unless(
                $this->technicianCreatedSale($venta, $user) || $this->technicianReviewedSale($venta, $user),
                404
            );
        } else {
            $cliente = $user->cliente;
            abort_unless($cliente && $venta->cliente_id === $cliente->id, 404);
        }

        $hasApprovedProof = $venta->comprobantes()->where('estado', 'aprobado')->exists();
        $isTechnicianSale = $isTechnician && $this->technicianCreatedSale($venta, $user);

        abort_unless(
            $venta->estado === 'confirmada'
                && ($venta->devuelta_at === null || $venta->facturada_at !== null)
                && ($hasApprovedProof || $isTechnicianSale),
            403,
            'La factura solo está disponible para compras aprobadas.'
        );
        abort_unless($request->isMethod('POST') || $venta->facturada_at !== null, 404);

        $venta->load(['cliente.user', 'detalles.producto', 'reservas', 'datosFiscales']);
        $fechaFactura = $venta->facturada_at ?? now();
        $footerHtml = view('cliente.factura-footer')->render();
        $pdf = LaravelPdf::view('cliente.factura', compact('venta', 'fechaFactura'))
            ->name('factura-venta-'.$venta->id.'.pdf')
            ->format('A4')
            ->margins(14, 14, 20, 14)
            ->withBrowsershot(function (Browsershot $browsershot) use ($footerHtml): void {
                $browsershot
                    ->showBrowserHeaderAndFooter()
                    ->hideHeader()
                    ->footerHtml($footerHtml);
            })
            ->download()
            ->toResponse($request);

        if ($venta->facturada_at === null) {
            $venta->forceFill(['facturada_at' => $fechaFactura])->save();
        }

        return $pdf;
    }
}
