<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ServicioController;
use App\Http\Controllers\EvidenciaController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\ConfirmPasswordController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\AnaliticsController;
use App\Http\Controllers\ComercialController;
use App\Http\Controllers\WhatsAppReservationController;
use App\Notifications\OrderStatusUpdated;


/*
|--------------------------------------------------------------------------
| RUTAS DE AUTENTICACIÓN (INVITADOS)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    // LOGIN
    Route::get('/login', [LoginController::class, 'showLoginForm'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'login']);

    // REGISTRO
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])
        ->name('register');

    Route::post('/register', [RegisterController::class, 'register']);
});

/*
|--------------------------------------------------------------------------
| LOGOUT (AUTENTICADOS)
|--------------------------------------------------------------------------
*/
Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| RUTAS PÚBLICAS
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return view('landing');
})->name('landing');

Route::get('/productos', [ProductoController::class, 'index'])
    ->name('public.productos');

Route::get('/servicios', function () {
    return view('publico.servicios.lista');
})->name('public.servicios');

// Rutas públicas protegidas para clientes autenticados
Route::middleware(['auth', 'auth.session', 'role:cliente'])->group(function () {
    Route::get('/servicios/agendar', [ServicioController::class, 'publicCreate'])
        ->name('public.servicios.create');
    Route::post('/servicios/agendar', [ServicioController::class, 'publicStore'])
        ->name('public.servicios.store');
    Route::get('/mis-servicios', [ServicioController::class, 'myServices'])
        ->name('public.servicios.mine');
    Route::get('/mis-servicios/{servicio}', [ServicioController::class, 'publicShow'])
        ->name('public.servicios.show');
    Route::get('/mis-servicios/{servicio}/pdf', [ServicioController::class, 'pdf'])
        ->name('public.servicios.pdf');
});
Route::get('/productos/{producto}', [ProductoController::class, 'show'])
    ->name('public.productos.show');
Route::post('/productos/{producto}/reservar', [ProductoController::class, 'reservar'])
    ->middleware('throttle:10,1')
    ->name('productos.reservar');


Route::middleware(['auth', 'auth.session', 'role:admin|tecnico'])->get('/admin/dashboard', function () {
    if (auth()->user()->hasRole('tecnico')) {
        $serviciosAsignados = \App\Models\Servicio::where('tecnico_id', auth()->id());
        $totalServicios = (clone $serviciosAsignados)->count();
        $serviciosPendientes = (clone $serviciosAsignados)->where('estado', 'pendiente')->count();
        $serviciosEnProgreso = (clone $serviciosAsignados)
            ->whereIn('estado', ['iniciado', 'en_progreso'])->count();
        $serviciosCompletados = (clone $serviciosAsignados)
            ->whereIn('estado', ['completado', 'finalizado'])->count();

        return view('admin.dashboard', compact(
            'totalServicios',
            'serviciosPendientes',
            'serviciosEnProgreso',
            'serviciosCompletados'
        ));
    }

    $totalProductos = \App\Models\Producto::count();
    $totalClientes = \App\Models\User::role('cliente')->count();
    $totalServicios = \App\Models\Servicio::count();
    $stockAgotado = \App\Models\Producto::whereColumn('stock', '<=', 'stock_reservado')->count();

    return view('admin.dashboard', compact('totalProductos', 'totalClientes', 'totalServicios', 'stockAgotado'));
})->name('admin.dashboard');

/*
|--------------------------------------------------------------------------
| RUTAS ADMIN
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'auth.session', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    // Analítica
    Route::get('/analitycs', [AnaliticsController::class, 'index'])->name('analitycs');

    // Compras de proveedores, ventas y movimientos de inventario
    Route::get('/compras', [ComercialController::class, 'compras'])->name('compras.index');
    Route::get('/compras/create', [ComercialController::class, 'crearCompra'])->name('compras.create');
    Route::get('/compras/{compra}', [ComercialController::class, 'detalleCompra'])->name('compras.show');
    Route::post('/compras', [ComercialController::class, 'guardarCompra'])->name('compras.store');
    Route::get('/ventas', [ComercialController::class, 'ventas'])->name('ventas.index');
    Route::get('/ventas/reportes/mensual/pdf', [ComercialController::class, 'reporteVentasMensuales'])
        ->name('ventas.reportes.mensual');
    Route::get('/ventas/{venta}/pdf', [ComercialController::class, 'reporteVentaPdf'])->name('ventas.pdf');
    Route::get('/ventas/{venta}', [ComercialController::class, 'detalleVenta'])->name('ventas.show');
    Route::get('/ventas/{venta}/edit', [ComercialController::class, 'editarVenta'])->name('ventas.edit');
    Route::put('/ventas/{venta}', [ComercialController::class, 'actualizarVenta'])->name('ventas.update');
    Route::patch('/ventas/{venta}/anular', [ComercialController::class, 'anularVenta'])->name('ventas.anular');
    Route::patch('/ventas/{venta}/entregada', [ComercialController::class, 'marcarVentaEntregada'])->name('ventas.entregada');
    Route::patch('/ventas/{venta}/devolver', [ComercialController::class, 'devolverVenta'])->name('ventas.devolver');
    Route::patch('/ventas/{venta}/reembolso', [ComercialController::class, 'registrarReembolso'])->name('ventas.reembolso');
    Route::get('/ventas/{venta}/historial', [ComercialController::class, 'historialVenta'])->name('ventas.historial');
    Route::get('/comprobantes/{comprobante}/imagen', [ComercialController::class, 'verComprobante'])
        ->name('comprobantes.imagen');
    Route::patch('/comprobantes/{comprobante}/aprobar', [ComercialController::class, 'aprobarComprobante'])
        ->name('comprobantes.aprobar');
    Route::patch('/comprobantes/{comprobante}/rechazar', [ComercialController::class, 'rechazarComprobante'])
        ->name('comprobantes.rechazar');
    Route::get('/kardex', [ComercialController::class, 'kardex'])->name('kardex.index');
    Route::get('/reservas-whatsapp', [WhatsAppReservationController::class, 'adminIndex'])
        ->name('reservas.whatsapp.index');
    Route::patch('/reservas-whatsapp/{reserva}/confirmar', [WhatsAppReservationController::class, 'confirm'])
        ->name('reservas.whatsapp.confirm');
    Route::patch('/reservas-whatsapp/{reserva}/cancelar', [WhatsAppReservationController::class, 'cancelForAdmin'])
        ->name('reservas.whatsapp.cancel');

    // ========================================
    // SERVICIOS - RUTAS COMPLETAS
    // ========================================
    Route::get('/servicios', [ServicioController::class, 'index'])->name('servicios.index');
    Route::get('/servicios/create', [ServicioController::class, 'create'])->name('servicios.create');
    Route::post('/servicios', [ServicioController::class, 'store'])->name('servicios.store');
    Route::get('/servicios/{servicio}', [ServicioController::class, 'show'])->name('servicios.show');
    // Generar reporte PDF (solo si el servicio está finalizado)
    Route::get('/servicios/{servicio}/pdf', [ServicioController::class, 'pdf'])->name('servicios.pdf');
    Route::get('/servicios/{servicio}/edit', [ServicioController::class, 'edit'])->name('servicios.edit');
    Route::put('/servicios/{servicio}', [ServicioController::class, 'update'])->name('servicios.update');
    Route::delete('/servicios/{servicio}', [ServicioController::class, 'destroy'])->name('servicios.destroy');

    // Evidencias (lógica en EvidenciaController)
    Route::get('/evidencias/create/{servicio}', [EvidenciaController::class, 'create'])->name('evidencias.create');
    Route::post('/servicios/{servicio}/evidencias', [EvidenciaController::class, 'store'])->name('evidencias.store');
    Route::get('/evidencias/{evidencia}/edit', [EvidenciaController::class, 'edit'])->name('evidencias.edit');
    Route::put('/evidencias/{evidencia}', [EvidenciaController::class, 'update'])->name('evidencias.update');
    Route::delete('/evidencias/{evidencia}', [EvidenciaController::class, 'destroy'])->name('evidencias.destroy');

    // ========================================
    // PRODUCTOS - RUTAS COMPLETAS
    // ========================================
    Route::get('/productos/catalogo', [ProductoController::class, 'catalogo'])->name('productos.catalogo');
    Route::get('/productos', [ProductoController::class, 'index'])->name('productos.index');
    Route::get('/productos/create', [ProductoController::class, 'create'])->name('productos.create');
    Route::post('/productos', [ProductoController::class, 'store'])->name('productos.store');
    Route::get('/productos/{producto}', [ProductoController::class, 'show'])->name('productos.show');
    Route::get('/productos/{producto}/edit', [ProductoController::class, 'edit'])->name('productos.edit');
    Route::put('/productos/{producto}', [ProductoController::class, 'update'])->name('productos.update');
    Route::delete('/productos/{producto}', [ProductoController::class, 'destroy'])->name('productos.destroy');

    // Clientes
    Route::get('/clientes', [ClienteController::class, 'index'])->name('clientes.index');
    Route::get('/clientes/create', [ClienteController::class, 'create'])->name('clientes.create');
    Route::post('/clientes', [ClienteController::class, 'store'])->name('clientes.store');
    Route::get('/clientes/{cliente}', [ClienteController::class, 'show'])->name('clientes.show');
    Route::get('/clientes/{cliente}/edit', [ClienteController::class, 'edit'])->name('clientes.edit');
    Route::put('/clientes/{cliente}', [ClienteController::class, 'update'])->name('clientes.update');
    Route::delete('/clientes/{cliente}', [ClienteController::class, 'destroy'])->name('clientes.destroy');
    // Usuarios
    Route::resource('usuarios', UsuarioController::class)->names('usuarios');
    Route::patch('/usuarios/{usuario}/cambiar-rol', [UsuarioController::class, 'changeRole'])->name('usuarios.changeRole');
});

/*
|--------------------------------------------------------------------------
| RUTAS CLIENTE
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'auth.session', 'role:cliente'])
    ->prefix('cliente')
    ->name('cliente.')
    ->group(function () {

        Route::get('/inicio', function () {
            return view('cliente.inicio');
        })->name('inicio');
        Route::get('/compras', [ComercialController::class, 'comprasCliente'])->name('compras.index');
        Route::get('/reservas', [WhatsAppReservationController::class, 'customerIndex'])->name('reservas.index');
        Route::patch('/reservas/{reserva}/cancelar', [WhatsAppReservationController::class, 'cancelForCustomer'])
            ->name('reservas.cancel');
        Route::post('/productos/{producto}/comprar', [ProductoController::class, 'solicitarCompra'])
            ->name('productos.comprar');
        Route::post('/compras/{venta}/comprobantes', [ProductoController::class, 'reenviarComprobante'])
            ->name('compras.comprobantes.store');
        Route::post('/compras/{venta}/facturar', [ComercialController::class, 'generarFactura'])
            ->name('compras.facturar');
        Route::get('/compras/{venta}/factura', [ComercialController::class, 'generarFactura'])
            ->name('compras.factura.descargar');
    });

Route::middleware(['auth', 'auth.session', 'role:tecnico'])
    ->prefix('tecnico')
    ->name('tecnico.')
    ->group(function () {
        Route::get('/inicio', fn () => redirect()->route('admin.dashboard'))->name('inicio');
        Route::get('/servicios', [ServicioController::class, 'index'])->name('servicios.index');
        Route::get('/servicios/create', [ServicioController::class, 'create'])->name('servicios.create');
        Route::post('/servicios', [ServicioController::class, 'store'])->name('servicios.store');
        Route::get('/servicios/{servicio}', [ServicioController::class, 'show'])->name('servicios.show');
        Route::get('/servicios/{servicio}/pdf', [ServicioController::class, 'pdf'])->name('servicios.pdf');
        Route::get('/servicios/{servicio}/edit', [ServicioController::class, 'edit'])->name('servicios.edit');
        Route::put('/servicios/{servicio}', [ServicioController::class, 'update'])->name('servicios.update');
        Route::get('/productos', [ProductoController::class, 'index'])->name('productos.index');
        Route::get('/ventas', [ComercialController::class, 'ventas'])->name('ventas.index');
        Route::get('/ventas/create', [ComercialController::class, 'crearVentaTecnico'])->name('ventas.create');
        Route::post('/ventas', [ComercialController::class, 'registrarVentaTecnico'])->name('ventas.store');
        Route::get('/ventas/{venta}', [ComercialController::class, 'detalleVenta'])->name('ventas.show');
        Route::post('/ventas/{venta}/facturar', [ComercialController::class, 'generarFactura'])->name('ventas.facturar');
        Route::get('/ventas/{venta}/factura', [ComercialController::class, 'generarFactura'])->name('ventas.factura.descargar');
        Route::get('/comprobantes/{comprobante}/imagen', [ComercialController::class, 'verComprobante'])
            ->name('comprobantes.imagen');
        Route::patch('/comprobantes/{comprobante}/aprobar', [ComercialController::class, 'aprobarComprobante'])
            ->name('comprobantes.aprobar');
        Route::patch('/comprobantes/{comprobante}/rechazar', [ComercialController::class, 'rechazarComprobante'])
            ->name('comprobantes.rechazar');
        Route::get('/clientes/create', [ClienteController::class, 'create'])->name('clientes.create');
        Route::post('/clientes', [ClienteController::class, 'store'])->name('clientes.store');
        Route::get('/evidencias/create/{servicio}', [EvidenciaController::class, 'create'])->name('evidencias.create');
        Route::post('/servicios/{servicio}/evidencias', [EvidenciaController::class, 'store'])->name('evidencias.store');
        Route::get('/evidencias/{evidencia}/edit', [EvidenciaController::class, 'edit'])->name('evidencias.edit');
        Route::put('/evidencias/{evidencia}', [EvidenciaController::class, 'update'])->name('evidencias.update');
        Route::delete('/evidencias/{evidencia}', [EvidenciaController::class, 'destroy'])->name('evidencias.destroy');
    });

/*
|--------------------------------------------------------------------------
| PERFIL Y SEGURIDAD (COMÚN)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::get('/confirm-password', [ConfirmPasswordController::class, 'showConfirmForm'])
        ->name('password.confirm');
    Route::post('/confirm-password', [ConfirmPasswordController::class, 'confirm'])
        ->middleware('throttle:6,1')
        ->name('password.confirm.store');

    Route::get('/evidencias/{evidencia}/archivo', [EvidenciaController::class, 'file'])
        ->name('evidencias.archivo');

    Route::put('/perfil/actualizar', [LoginController::class, 'updateProfile'])
        ->name('profile.update');

    Route::post('/verificar-password', [LoginController::class, 'verificarActual'])
        ->name('password.confirm.ajax');

    Route::get('/email/verify', [\App\Http\Controllers\Auth\VerificationController::class, 'show'])
        ->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [\App\Http\Controllers\Auth\VerificationController::class, 'verify'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [\App\Http\Controllers\Auth\VerificationController::class, 'resend'])
        ->name('verification.send');

    // Marcar notificación individual como leída y redirigir
    Route::get('/notifications/{notification}/read', function (\Illuminate\Notifications\DatabaseNotification $notification) {
        if ($notification->notifiable_id === auth()->id()) {
            $notification->markAsRead();
        }
        $url = $notification->data['url'] ?? '/';
        return redirect($url);
    })->name('notification.read');

    // Marcar notificaciones como leídas
    Route::get('/notifications/mark-as-read', function () {
        $user = auth()->user();
        if ($user) {
            $user->unreadNotifications->markAsRead();
        }
        return redirect()->back();
    })->name('markAsRead');

    // Ruta de prueba para enviar una notificación al usuario autenticado
    Route::get('/test-notification', function () {
        $user = auth()->user();

        if (! $user) {
            return "Debes estar logueado para probar esto.";
        }

        // Usar notificación concreta serializable para la cola
        $user->notify(new \App\Notifications\TestNotification());

        return 'Notificación enviada a la cola...';
    })->name('test.notification');
});
Route::middleware('guest')->group(function () {

    // Formulario para pedir link
    Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])
        ->name('password.request');

    // Enviar email
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])
        ->middleware('throttle:6,1')
        ->name('password.email');

    // Formulario para resetear
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])
        ->name('password.reset');

    // Guardar nueva contraseña
    Route::post('/reset-password', [ResetPasswordController::class, 'reset'])
        ->name('password.update');
});
