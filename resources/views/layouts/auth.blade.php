<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>CJ COMP | Autenticación</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://unpkg.com" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">

    {{-- Bootstrap 4 --}}
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

    {{-- Icons --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css">

    {{-- AOS --}}
    <link rel="stylesheet" href="https://unpkg.com/aos@2.3.4/dist/aos.css" />

    {{-- Tus estilos --}}
    @include('layouts.estilo')
</head>

<body class="background" style="display: flex; flex-direction: column; min-height: 100vh;">
    <x-notificaciones />

    {{-- NAVBAR --}}
    @include('layouts.navbar_auth')

    {{-- CONTENIDO --}}
    @include('auth.verification-banner')
    <div class="hero-custom flex-grow-1 d-flex align-items-center justify-content-center py-4 py-md-5">
        <div class="container-fluid px-3 px-md-4">
            <div class="row justify-content-center">
                <div class="col-12 col-sm-10 col-md-8 col-lg-5" data-aos="fade-up">
                    <div class="card shadow-lg border-0 p-3 p-md-4">
                        @yield('contenido')
                    </div>

                </div>
            </div>
        </div>
    </div>

    {{-- FOOTER --}}
    @include('layouts.footer')
    @include('layouts.scripts')
    @include('auth.editar')
    @stack('scripts')
    @yield('js')
</body>

</html>
