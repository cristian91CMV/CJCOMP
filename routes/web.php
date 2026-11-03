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
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\AnaliticsController;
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
Route::middleware(['auth', 'role:cliente'])->group(function () {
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
    ->name('productos.reservar');





/*
|--------------------------------------------------------------------------
| RUTAS ADMIN
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {

    // Dashboard principal del administrador
    Route::get('/dashboard', function () {
        $totalProductos = \App\Models\Producto::count();
        $totalClientes = \App\Models\User::role('cliente')->count();
        $totalServicios = \App\Models\Servicio::count();
        $stockBajo = \App\Models\Producto::whereRaw('(stock_fisico - stock_reservado) <= stock_seguridad')->count();

        return view('admin.dashboard', compact('totalProductos', 'totalClientes', 'totalServicios', 'stockBajo'));
    })->name('dashboard');

    // Analítica
    Route::get('/analitycs', [AnaliticsController::class, 'index'])->name('analitycs');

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
Route::middleware(['auth', 'role:cliente'])
    ->prefix('cliente')
    ->name('cliente.')
    ->group(function () {

        Route::get('/inicio', function () {
            return view('cliente.inicio');
        })->name('inicio');
    });

/*
|--------------------------------------------------------------------------
| PERFIL Y SEGURIDAD (COMÚN)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {

    Route::put('/perfil/actualizar', [LoginController::class, 'updateProfile'])
        ->name('profile.update');

    Route::post('/verificar-password', [LoginController::class, 'verificarActual'])
        ->name('password.confirm.ajax');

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
        ->name('password.email');

    // Formulario para resetear
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])
        ->name('password.reset');

    // Guardar nueva contraseña
    Route::post('/reset-password', [ResetPasswordController::class, 'reset'])
        ->name('password.update');
});
