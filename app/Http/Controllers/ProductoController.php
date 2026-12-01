<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\ProductoItem;
use App\Models\Venta;
use App\Models\HistorialVenta;
use App\Models\User;
use App\Models\Reserva;
use App\Notifications\CompraActualizada;
use App\Notifications\WhatsAppReservationUpdated;
use App\Services\ComprobanteService;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Throwable;


class ProductoController extends Controller
{
    /**
     * Listado público o tabla de gestión/consulta según el rol.
     */
    public function index()
    {
        if (auth()->check() && auth()->user()->hasAnyRole(['admin', 'tecnico'])) {
            return view('admin.productos.index');
        }

        $productos = Producto::query()
            ->with('imagenes')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('publico.productos.catalogo', compact('productos'));
    }

    /**
     * Mostrar el catálogo público al administrador.
     */
    public function catalogo()
    {
        $productos = Producto::query()
            ->with('imagenes')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('publico.productos.catalogo', compact('productos'));
    }

    /**
     * Mostrar formulario de creación
     */
    public function create()
    {
        return view('admin.productos.create');
    }

    /**
     * Guardar nuevo producto
     */
    public function store(Request $request, InventoryService $inventoryService)
    {
        $request->merge(['seriales' => $this->normalizarSeriales($request->input('seriales', []))]);
        $datos = $request->validate([
            'nombre'          => 'required|string|max:255',
            'marca'           => 'nullable|string|max:255',
            'precio'          => 'required|numeric|min:0',
            'stock'           => 'required|integer|min:0',
            'seriales'        => 'array',
            'seriales.*'      => 'required|string|max:255|distinct|unique:productos_items,numero_serie',
            'imagenes'        => 'nullable|array|max:10',
            'imagenes.*'      => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        if (count($datos['seriales']) !== (int) $datos['stock']) {
            throw ValidationException::withMessages([
                'seriales' => 'Ingresa un número de serie por cada unidad en stock.',
            ]);
        }

        $producto = new Producto([
            'nombre' => $datos['nombre'],
            'marca' => $datos['marca'] ?? null,
            'precio' => $datos['precio'],
            'stock' => 0,
        ]);

        $this->guardarProducto($request, $producto, $inventoryService, (int) $datos['stock'], $datos['seriales']);
        return redirect()->route('admin.productos.index')->with('success', 'Producto creado correctamente.');
    }

    /**
     * Mostrar detalle de un producto
     */
    public function show(Producto $producto, InventoryService $inventoryService)
    {
        if (auth()->check() && auth()->user()->hasRole('admin')) {
            return view('admin.productos.show', compact('producto'));
        }

        if (auth()->check() && auth()->user()->hasRole('tecnico')) {
            return redirect()->route('tecnico.productos.index');
        }

        $inventoryService->releaseExpiredReservationsForProduct($producto->id);
        $producto->refresh();

        return view('publico.productos.show', compact('producto'));
    }

    /**
     * Mostrar formulario de edición
     */
    public function edit(Producto $producto)
    {
        return view('admin.productos.edit', compact('producto'));
    }

    /**
     * Actualizar producto existente
     */
    public function update(Request $request, Producto $producto, InventoryService $inventoryService)
    {
        $request->merge([
            'seriales' => $this->normalizarSeriales($request->input('seriales', [])),
            'seriales_existentes' => $this->normalizarSerialesExistentes($request->input('seriales_existentes', [])),
        ]);

        $itemsEditables = $producto->items()
            ->where('estado', 'disponible')
            ->get()
            ->keyBy(fn (ProductoItem $item) => (string) $item->id);
        $serialesExistentes = $request->input('seriales_existentes');

        if (
            !is_array($serialesExistentes)
            || array_diff(array_map('strval', array_keys($serialesExistentes)), array_keys($itemsEditables->all())) !== []
        ) {
            throw ValidationException::withMessages([
                'seriales_existentes' => 'Actualiza únicamente números de serie disponibles de este producto.',
            ]);
        }

        $rules = [
            'nombre'          => 'required|string|max:255',
            'marca'           => 'nullable|string|max:255',
            'precio'          => 'required|numeric|min:0',
            'seriales'        => 'array',
            'seriales.*'      => 'required|string|max:255|distinct|unique:productos_items,numero_serie',
            'seriales_existentes' => 'array',
            'imagenes'        => 'nullable|array|max:10',
            'imagenes.*'      => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ];

        foreach (array_keys($serialesExistentes) as $itemId) {
            $rules["seriales_existentes.{$itemId}"] = [
                'required',
                'string',
                'max:255',
                'distinct',
                Rule::unique('productos_items', 'numero_serie')->ignore((int) $itemId),
            ];
        }

        $datos = $request->validate($rules);

        $producto->nombre = $datos['nombre'];
        $producto->marca = $datos['marca'] ?? null;
        $producto->precio = $datos['precio'];

        $this->guardarProducto(
            $request,
            $producto,
            $inventoryService,
            0,
            $datos['seriales'],
            $datos['seriales_existentes']
        );

        return redirect()->route('admin.productos.index')->with('success', 'Producto actualizado correctamente.');
    }

    /**
     * Reservar producto por WhatsApp
     */
    public function reservar(Request $request, Producto $producto, InventoryService $inventoryService)
    {
        if (! auth()->check()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Inicia sesion con una cuenta de cliente para solicitar una reserva.',
                    'login_url' => route('login'),
                ], 401);
            }

            return redirect()->route('login')
                ->with('error', 'Inicia sesion con una cuenta de cliente para solicitar una reserva.');
        }

        abort_unless(auth()->user()->hasRole('cliente'), 403);

        try {
            $reserva = $inventoryService->createWhatsAppReservationRequest($producto->id, auth()->id());
            if ($reserva->wasRecentlyCreated) {
                $cliente = auth()->user();
                User::whereHas('roles', fn ($query) => $query->where('name', 'admin'))
                    ->get()
                    ->each(fn (User $admin) => $admin->notify(new WhatsAppReservationUpdated(
                        "Nueva solicitud WhatsApp #{$reserva->id}: {$cliente->name} consulta por {$producto->nombre}. Confirma solo despues de recibir su mensaje.",
                        route('admin.reservas.whatsapp.index'),
                        $reserva->id,
                        'reserva_whatsapp_solicitada'
                    )));
            }
            $mensaje = "Hola, quiero reservar por WhatsApp el producto {$producto->nombre} ({$producto->marca}) por Bs. "
                . number_format((float) $producto->precio, 2)
                . ". Mi codigo de solicitud CJCOMP es #{$reserva->id}. Cuando confirmen disponibilidad, la reserva queda apartada por 24 horas. La solicitud es valida por una hora.";
            $telefonoWhatsApp = preg_replace('/[^0-9]+/', '', (string) config('company.whatsapp'));
            if ($telefonoWhatsApp === '') {
                throw new \RuntimeException('No hay un numero de WhatsApp configurado.');
            }
            $urlWhatsApp = 'https://wa.me/' . $telefonoWhatsApp . '?text=' . urlencode($mensaje);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'redirect_url' => $urlWhatsApp,
                    'reservation_id' => $reserva->id,
                    'manage_url' => route('cliente.reservas.index'),
                    'confirmed' => $reserva->whatsapp_confirmed_at !== null,
                    'expires_at' => $reserva->expires_at->toIso8601String(),
                ]);
            }

            return redirect()->away($urlWhatsApp);
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->validator->errors()->first(),
                ], 409);
            }

            return back()->withErrors($e->errors());
        } catch (Throwable $e) {
            report($e);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se pudo preparar la solicitud. Intentalo de nuevo.',
                ], 500);
            }

            return back()->withErrors([
                'reserva' => 'No se pudo preparar la solicitud. Intentalo de nuevo.',
            ]);
        }
    }

    public function solicitarCompra(
        Request $request,
        Producto $producto,
        InventoryService $inventoryService,
        ComprobanteService $comprobanteService
    )
    {
        $datos = $request->validate([
            'comprobante' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'razon_social' => 'nullable|string|max:255',
            'nit' => 'nullable|string|max:30',
        ]);
        $cliente = $request->user()->cliente;

        if ($cliente === null) {
            throw ValidationException::withMessages([
                'comprobante' => 'Tu cuenta no tiene un perfil de cliente asociado.',
            ]);
        }

        $rutaComprobante = $comprobanteService->store($datos['comprobante']);

        try {
            DB::transaction(function () use ($request, $producto, $cliente, $rutaComprobante, $inventoryService, $datos): void {
                $razonSocial = trim((string) ($datos['razon_social'] ?? ''));
                $nit = trim((string) ($datos['nit'] ?? ''));
                $nombreCompleto = trim(implode(' ', array_filter([
                    $cliente->nombre,
                    $cliente->apellido_paterno,
                    $cliente->apellido_materno,
                ])));
                $razonSocialFiscal = $razonSocial
                    ?: ($cliente->datosFiscales?->razon_social ?: ($nombreCompleto ?: $request->user()->name));
                $nitFiscal = $nit
                    ?: ($cliente->datosFiscales?->nit ?: '0');

                $cliente->datosFiscales()->updateOrCreate(
                    ['cliente_id' => $cliente->id],
                    [
                        'razon_social' => $razonSocialFiscal,
                        'nit' => $nitFiscal,
                    ]
                );

                $venta = Venta::create([
                    'user_id' => $request->user()->id,
                    'cliente_id' => $cliente->id,
                    'metodo_pago' => 'Yape',
                    'fecha' => now(),
                    'estado' => 'borrador',
                ]);
                $venta->datosFiscales()->create([
                    'razon_social' => $razonSocialFiscal,
                    'nit' => $nitFiscal,
                ]);
                $venta->detalles()->create([
                    'producto_id' => $producto->id,
                    'descripcion' => $producto->nombre,
                    'cantidad' => 1,
                    'precio_unitario' => $producto->precio,
                    'costo_unitario' => null,
                ]);

                $inventoryService->reserveProduct($producto->id, $request->user()->id, $venta->id);
                $venta->comprobantes()->create([
                    'imagen' => $rutaComprobante,
                    'fecha_envio' => now(),
                    'estado' => 'pendiente',
                ]);
                HistorialVenta::create([
                    'venta_id' => $venta->id,
                    'id_usuario' => $request->user()->id,
                    'accion' => 'venta_creada',
                    'descripcion' => 'Venta creada y reserva inicial registrada.',
                ]);
                HistorialVenta::create([
                    'venta_id' => $venta->id,
                    'id_usuario' => $request->user()->id,
                    'accion' => 'comprobante_enviado',
                    'descripcion' => 'Comprobante enviado para revisión administrativa.',
                ]);

                Notification::send(
                    User::whereHas('roles', fn ($query) => $query->where('name', 'admin'))->get(),
                    new CompraActualizada(
                        "Nueva compra #{$venta->id} de {$request->user()->name}; comprobante pendiente de revisión.",
                        route('admin.ventas.index'),
                        $venta->id,
                        'compra_recibida'
                    )
                );
                Notification::send(
                    User::whereHas('roles', fn ($query) => $query->where('name', 'tecnico'))->get(),
                    new CompraActualizada(
                        "Nueva compra #{$venta->id} de {$request->user()->name}; comprobante pendiente de revisión.",
                        route('tecnico.ventas.index'),
                        $venta->id,
                        'compra_recibida'
                    )
                );
            });
        } catch (Throwable $exception) {
            $comprobanteService->delete($rutaComprobante);
            throw $exception;
        }

        return redirect()->route('cliente.compras.index')
            ->with('success', 'Recibimos tu comprobante. Tu compra está pendiente de confirmación por el administrador.');
    }

    public function reenviarComprobante(
        Request $request,
        Venta $venta,
        ComprobanteService $comprobanteService,
        InventoryService $inventoryService
    ) {
        $cliente = $request->user()->cliente;
        abort_unless($cliente && $venta->cliente_id === $cliente->id, 404);

        $datos = $request->validate([
            'comprobante' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);
        $rutaComprobante = $comprobanteService->store($datos['comprobante']);

        try {
            DB::transaction(function () use ($venta, $rutaComprobante, $request, $cliente, $inventoryService): void {
                $venta = Venta::whereKey($venta->id)->lockForUpdate()->firstOrFail();
                if ($venta->cliente_id !== $cliente->id || $venta->estado !== 'borrador') {
                    throw ValidationException::withMessages([
                        'comprobante' => 'Esta compra ya no admite comprobantes.',
                    ]);
                }

                $reservas = $venta->reservas()
                    ->orderBy('producto_id')
                    ->lockForUpdate()
                    ->get();
                $hasPendingComprobante = $venta->comprobantes()
                    ->where('estado', 'pendiente')
                    ->exists();
                $hasTimelyComprobante = $reservas->contains(fn (Reserva $reserva) => $venta->comprobantes()
                    ->where('fecha_envio', '<=', $reserva->expires_at)
                    ->exists());
                if (
                    $reservas->isEmpty()
                    || $hasPendingComprobante
                    || !$hasTimelyComprobante
                ) {
                    throw ValidationException::withMessages([
                        'comprobante' => 'La compra ya no puede continuar o todavía tiene un comprobante en revisión.',
                    ]);
                }

                $inventoryService->restoreReservationForSale($reservas->first()->id, $venta->id);
                $venta->comprobantes()->create([
                    'imagen' => $rutaComprobante,
                    'fecha_envio' => now(),
                    'estado' => 'pendiente',
                ]);
                HistorialVenta::create([
                    'venta_id' => $venta->id,
                    'id_usuario' => $request->user()->id,
                    'accion' => 'comprobante_enviado',
                    'descripcion' => 'Se envió un nuevo comprobante para revisión administrativa.',
                ]);

                Notification::send(
                    User::whereHas('roles', fn ($query) => $query->where('name', 'admin'))->get(),
                    new CompraActualizada(
                        "El cliente {$request->user()->name} envió un nuevo comprobante para la compra #{$venta->id}.",
                        route('admin.ventas.index'),
                        $venta->id,
                        'comprobante_recibido'
                    )
                );
                Notification::send(
                    User::whereHas('roles', fn ($query) => $query->where('name', 'tecnico'))->get(),
                    new CompraActualizada(
                        "El cliente {$request->user()->name} envió un nuevo comprobante para la compra #{$venta->id}.",
                        route('tecnico.ventas.index'),
                        $venta->id,
                        'comprobante_recibido'
                    )
                );
            });
        } catch (Throwable $exception) {
            $comprobanteService->delete($rutaComprobante);
            throw $exception;
        }

        return redirect()->route('cliente.compras.index')
            ->with('success', 'El comprobante fue enviado para revisión del administrador.');
    }

    /**
     * Eliminar producto
     */
    public function destroy(Producto $producto)

    {
        if (
            $producto->detallesCompra()->exists()
            || $producto->detallesVenta()->exists()
            || $producto->movimientos()->exists()
        ) {
            return back()->withErrors(['error' => 'El producto tiene movimientos registrados y no se puede eliminar.']);
        }
        $rutas = $producto->imagenes()->pluck('ruta')->all();
        $producto->delete();
        Storage::disk('public')->delete($rutas);

        return redirect()->route('admin.productos.index')->with('success', 'Producto eliminado correctamente.');
    }
    /** Guardar los datos y añadir imágenes; eliminar archivos nuevos si falla la operación. */
    private function guardarProducto(
        Request $request,
        Producto $producto,
        InventoryService $inventoryService,
        int $stockInicial = 0,
        array $seriales = [],
        array $serialesExistentes = []
    ): void
    {
        $rutas = [];
        try {
            DB::transaction(function () use ($request, $producto, $inventoryService, $stockInicial, $seriales, $serialesExistentes, &$rutas) {
                $producto->save();

                foreach ($serialesExistentes as $itemId => $numeroSerie) {
                    $producto->items()
                        ->whereKey($itemId)
                        ->where('estado', 'disponible')
                        ->lockForUpdate()
                        ->firstOrFail()
                        ->update(['numero_serie' => $numeroSerie]);
                }

                if ($stockInicial > 0) {
                    $inventoryService->registerEntry($producto->id, $stockInicial, null, $seriales);
                } elseif ($seriales !== []) {
                    $inventoryService->registerEntry($producto->id, count($seriales), null, $seriales);
                }

                $orden = ($producto->imagenes()->max('orden') ?? -1) + 1;
                foreach ($request->file('imagenes', []) as $file) {
                    $ruta = $file->store('productos', 'public');
                    if ($ruta === false) {
                        throw new \RuntimeException('No se pudo guardar la imagen.');
                    }
                    $rutas[] = $ruta;
                    $producto->imagenes()->create(['ruta' => $ruta, 'orden' => $orden++]);
                }
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($rutas);
            throw $exception;
        }
    }

    private function normalizarSeriales(mixed $seriales): array
    {
        if (is_array($seriales)) {
            return array_values(array_filter(array_map(
                static fn ($serial) => trim((string) $serial),
                $seriales
            ), static fn ($serial) => $serial !== ''));
        }

        return array_values(array_filter(array_map(
            'trim',
            preg_split('/\R/u', (string) $seriales) ?: []
        ), static fn ($serial) => $serial !== ''));
    }

    private function normalizarSerialesExistentes(mixed $seriales): mixed
    {
        if (!is_array($seriales)) {
            return $seriales;
        }

        return array_map(static fn ($serial) => trim((string) $serial), $seriales);
    }
}
