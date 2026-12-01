<!DOCTYPE html>
<html lang="es">
@php
    $usesLivewire = request()->routeIs(
        'admin.usuarios.index',
        'admin.servicios.index',
        'tecnico.servicios.index',
        'admin.productos.index',
        'tecnico.productos.index',
        'admin.clientes.index',
        'admin.clientes.show',
        'admin.ventas.index',
        'tecnico.ventas.index',
        'admin.kardex.index',
        'admin.compras.index',
        'cliente.compras.index'
    );
@endphp
@include('layouts.head', ['usesLivewire' => $usesLivewire])

<body class="background">

    @include('layouts.header')

    <x-notificaciones />
    @include('auth.verification-banner')

    <main style="min-height: 80vh;" class="w-100">
        <div class="px-2 px-sm-3 px-md-4 py-3 py-md-4">
            @yield('contenido')
        </div>
    </main>
    @include('layouts.footer')
    @include('layouts.scripts', ['usesLivewire' => $usesLivewire])
    @include('auth.editar')
    @yield('js')
</body>

</html>
