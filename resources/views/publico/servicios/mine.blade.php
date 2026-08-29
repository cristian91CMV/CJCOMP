@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <div class="hero-custom">
        <div class="container text-center" data-aos="fade-down">
            <h1 class="hero-title">MIS <span class="text-cyan">SERVICIOS</span></h1>
            <p class="text-white opacity-75">Consulta el estado de tus servicios técnicos</p>
            <a href="{{ route('public.servicios') }}" class="text-white text-left transition btn btn-outline-info mt-3">
                <i class="bi bi-arrow-left "></i> Volver
            </a>
            <a href="{{ route('public.servicios.create') }}" class="text-white text-left transition btn btn-outline-info mt-3 py-2">
                <i class="bi bi-plus "></i> Agregar Servicio
            </a>
        </div>
    </div>
    <br><br><br>
    <section class="container mt-n5 pb-5">
        @if ($servicios->isEmpty())
            <div class="alert alert-info shadow" data-aos="fade-up">
                No tienes servicios registrados.
            </div>
        @else
            <div class="row">
                @foreach ($servicios as $index => $servicio)
                    <div class="col-md-6 mb-4" data-aos="fade-up" data-aos-delay="{{ $index * 100 }}">
                        <a href="{{ route('public.servicios.show', $servicio->id) }}" class="text-decoration-none">
                            <div class="card feature-card shadow border-0 h-100">
                                <div class="card-body">
                                    <div class="justify-content-between align-items-start">
                                        <h5 class="text-info font-weight-bold">
                                            {{ $servicio->nombre_servicio }}
                                        </h5>
                                        @if ($servicio->estado == 'pendiente')
                                            <span
                                                class="badge badge-light text-dark">{{ strtoupper($servicio->estado) }}</span>
                                        @elseif ($servicio->estado == 'iniciado')
                                            <span
                                                class="badge badge-dark text-white">{{ strtoupper($servicio->estado) }}</span>
                                        @elseif ($servicio->estado == 'en_progreso')
                                            <span
                                                class="badge badge-warning text-dark">{{ strtoupper($servicio->estado) }}</span>
                                        @elseif ($servicio->estado == 'completado')
                                            <span
                                                class="badge badge-success text-white">{{ strtoupper($servicio->estado) }}</span>
                                        @elseif ($servicio->estado == 'finalizado')
                                            <span
                                                class="badge badge-danger text-white">{{ strtoupper($servicio->estado) }}</span>
                                        @endif
                                    </div>

                                    <p class="text-light opacity-75 small mt-2">
                                        {{ Str::limit($servicio->descripcion ?? 'Sin descripción', 100) }}
                                    </p>

                                    <hr class="bg-secondary">

                                    <div class="d-flex justify-content-between small text-white">
                                        <span>📅 {{ $servicio->fecha_agendada?->format('d/m/Y') }}</span>
                                        <span class="text-cyan font-weight-bold">Bs
                                            {{ number_format($servicio->costo_servicio, 2) }}</span>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
