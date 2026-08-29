@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <section class="container mt-5 pb-5">
        <div class="card shadow border-0" data-aos="fade-up">
            <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                <h4 class="mb-0">{{ $servicio->nombre_servicio }}</h4>
                @if ($servicio->estado == 'pendiente')
                    <span class="badge badge-light text-dark">{{ strtoupper($servicio->estado) }}</span>
                @elseif ($servicio->estado == 'iniciado')
                    <span class="badge badge-dark text-white">{{ strtoupper($servicio->estado) }}</span>
                @elseif ($servicio->estado == 'en_progreso')
                    <span class="badge badge-warning text-dark">{{ strtoupper($servicio->estado) }}</span>
                @elseif ($servicio->estado == 'completado')
                    <span class="badge badge-success text-white">{{ strtoupper($servicio->estado) }}</span>
                @elseif ($servicio->estado == 'finalizado')
                    <span class="badge badge-danger text-white">{{ strtoupper($servicio->estado) }}</span>
                @endif
            </div>

            <div class="card-body text-white">
                <div class="row mb-4">
                    <div class="col-md-6" data-aos="fade-right" data-aos-delay="200">
                        <p><strong class="text-cyan">Descripción:</strong></p>
                        <p class="opacity-75 text-justify">{{ $servicio->descripcion ?? 'Sin descripción' }}</p>
                    </div>

                    <div class="col-md-6 text-md-right" data-aos="fade-left" data-aos-delay="300">
                        <ul class="list-unstyled text-align-right">
                            <li class="mb-2">
                                <span class="badge badge-info mr-2">Fecha agendada:</span>
                                <span>{{ $servicio->fecha_agendada?->format('d/m/Y') }}</span>
                            </li>
                            <li class="mb-2">
                                @if ($servicio->estado == 'finalizado')
                                    <span class="badge badge-warning mr-2">Fecha de finalización:</span>
                                    <span>{{ $servicio->fecha_finalizacion?->format('d/m/Y') ?? 'No definida' }}</span>
                                @else
                                    <span class="badge badge-warning mr-2">Entrega estimada:</span>
                                    <span>{{ $servicio->fecha_estimada_entrega?->format('d/m/Y') ?? 'No definida' }}</span>
                                @endif
                            </li>
                            <li class="mb-2">
                                <span class="badge badge-success mr-2">Costo total:</span>
                                <span class="font-weight-bold">Bs {{ number_format($servicio->costo_servicio, 2) }}</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <hr class="border-secondary">

                <h5 class="mb-4 text-cyan"><i class="bi bi-images"></i> Evidencias del Trabajo</h5>

                <div class="row">
                    @forelse($servicio->evidencias as $index => $e)
                        <div class="col-md-4 mb-4" data-aos="zoom-in" data-aos-delay="{{ $index * 100 }}">
                            <div class="card bg-secondary border-0 h-100 shadow-sm">
                                <img src="{{ asset('storage/evidencias/' . $e->archivo_ruta) }}"
                                    class="card-img-top img-fluid rounded-top" style="height: 200px; object-fit: cover;"
                                    alt="Evidencia">
                                <div class="card-body p-2 d-flex align-items-center justify-content-center">
                                    <p class="card-text small text-white text-center mb-0">
                                        {{ $e->descripcion_progreso ?? 'Sin descripción' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12 text-center py-4">
                            <p class="text-muted italic">No hay evidencias aún de este proceso.</p>
                        </div>
                    @endforelse
                </div>

                <div class="mt-3 d-flex justify-content-between" data-aos="fade-up" data-aos-delay="400">
                    <a href="{{ route('public.servicios.mine') }}" class="btn btn-outline-info">
                        <i class="bi bi-arrow-left"></i> Volver a mis servicios
                    </a>
                    @if ($servicio->estado == 'finalizado')
                        <button onclick="descargarPDF('{{ route('public.servicios.pdf', $servicio->id) }}')"
                            class="btn btn-outline-danger" title="Descargar PDF" type="button">
                            <i class="bi bi-file-pdf"></i> Exportar PDF
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
