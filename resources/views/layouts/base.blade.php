<!DOCTYPE html>
<html lang="es">
@include('layouts.head')

<body class="background">

    @include('layouts.header')

    <x-notificaciones />

    <main style="min-height: 80vh;" class="w-100">
        <div class="px-2 px-sm-3 px-md-4 py-3 py-md-4">
            @yield('contenido')
        </div>
    </main>
    @include('layouts.footer')
    @include('layouts.scripts')
    @include('auth.editar')
    @yield('js')
</body>

</html>
