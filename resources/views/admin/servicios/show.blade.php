@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')
    @php
        $esTecnico = auth()->user()->hasRole('tecnico');
        $rutaServicio = $esTecnico ? 'tecnico.servicios' : 'admin.servicios';
    @endphp

    <div class="hero-custom">
        <div class="shape-blob" style="top: -100px; left: -100px;"></div>
        <div class="container text-center">
            <div class="row justify-content-center">
                <div class="col-lg-10 hero-content" data-aos="fade-down">
                    <h1 class="hero-title">DETALLE DEL <span class="text-cyan">SERVICIO</span></h1>
                    <p class="lead opacity-75 mt-4 text-white">Información completa del servicio técnico</p>
                </div>
            </div>
        </div>
    </div>

    <section class="container mt-n5 pb-5">
        <div class="row justify-content-center">
            <div class="col-lg-10" data-aos="fade-up">

                {{-- INFORMACIÓN DEL SERVICIO --}}
                <div class="card shadow-lg border-0 mb-4" style="border-radius: 20px;">
                    <div class="card-header bg-white py-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <h4 class="mb-0 font-weight-bold text-dark">
                                <i class="bi bi-eye-fill text-info mr-2"></i>
                                Información del Servicio
                            </h4>
                            <a href="{{ route($rutaServicio . '.index') }}" class="btn btn-outline-secondary rounded-pill">
                                <i class="bi bi-arrow-left mr-2"></i>Volver
                            </a>
                        </div>
                    </div>

                    <div class="card-body p-5">
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label class="text-muted small text-uppercase font-weight-bold">ID Registro</label>
                                <p class="h5 text-dark">#{{ $servicio->id }}</p>
                            </div>

                            <div class="col-md-6 mb-4 text-md-right">
                                <label class="text-muted small text-uppercase font-weight-bold d-block">Estado
                                    Actual</label>
                                @php
                                    $clases = [
                                        'pendiente' => 'secondary',
                                        'iniciado' => 'info',
                                        'en_progreso' => 'warning',
                                        'completado' => 'success',
                                        'finalizado' => 'dark',
                                    ];
                                    $clase = $clases[$servicio->estado] ?? 'secondary';
                                @endphp
                                <span class="badge badge-{{ $clase }} px-4 py-2 rounded-pill">
                                    {{ strtoupper(str_replace('_', ' ', $servicio->estado)) }}
                                </span>
                            </div>

                            <div class="col-12">
                                <hr>
                            </div>

                            <div class="col-12 mb-4">
                                <label class="text-muted small text-uppercase font-weight-bold">Nombre del Servicio</label>
                                <p class="h4 font-weight-bold text-info mb-0">{{ $servicio->nombre_servicio }}</p>
                            </div>

                            <div class="col-md-6 mb-4">
                                <label class="text-muted small text-uppercase font-weight-bold">Cliente</label>
                                <p class="h5 text-dark mb-1">
                                    {{ $servicio->cliente ? $servicio->cliente->nombre . ' ' . $servicio->cliente->apellido_paterno . ' ' . ($servicio->cliente->apellido_materno ?? '') : 'Sin cliente' }}
                                </p>
                                @unless ($esTecnico)
                                    <small class="text-muted">{{ $servicio->cliente->user->email ?? '' }}</small>
                                @endunless
                            </div>

                            <div class="col-md-6 mb-4">
                                <label class="text-muted small text-uppercase font-weight-bold">Costo del Servicio</label>
                                <p class="h4 text-success font-weight-bold mb-0">Bs {{ number_format($servicio->costo_servicio, 2) }}</p>
                            </div>

                            <div class="col-md-6 mb-4">
                                <label class="text-muted small text-uppercase font-weight-bold">Técnico responsable</label>
                                <p class="h5 text-dark mb-0">{{ $servicio->tecnico?->name ?? 'Sin asignar' }}</p>
                            </div>

                            @if ($servicio->diagnostico_tecnico)
                                <div class="col-12 mb-4">
                                    <label class="text-muted small text-uppercase font-weight-bold">Diagnóstico técnico</label>
                                    <p class="text-secondary p-3 rounded mb-0" style="background: #f4f7f6; line-height: 1.8; white-space: pre-line;">
                                        {{ $servicio->diagnostico_tecnico }}
                                    </p>
                                </div>
                            @endif

                            @if ($servicio->observaciones_tecnicas)
                                <div class="col-12 mb-4">
                                    <label class="text-muted small text-uppercase font-weight-bold">Observaciones técnicas internas</label>
                                    <p class="text-secondary p-3 rounded mb-0" style="background: #f4f7f6; line-height: 1.8; white-space: pre-line;">
                                        {{ $servicio->observaciones_tecnicas }}
                                    </p>
                                </div>
                            @endif

                            <div class="col-12 mb-4">
                                <label class="text-muted small text-uppercase font-weight-bold">Descripción</label>
                                <p class="text-secondary p-3 rounded mb-0" style="background: #f4f7f6; line-height: 1.8;">
                                    {{ $servicio->descripcion ?: 'Sin descripción disponible.' }}
                                </p>
                            </div>

                            <div class="col-12">
                                <hr>
                            </div>

                            <div class="col-md-4 mb-3">
                                <div class="d-flex align-items-center text-muted">
                                    <i class="bi bi-calendar-event mr-2" style="font-size: 1.5rem;"></i>
                                    <div>
                                        <small class="d-block font-weight-bold">Fecha Agendada</small>
                                        <span>{{ \Carbon\Carbon::parse($servicio->fecha_agendada)->format('d/m/Y') }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4 mb-3">
                                <div class="d-flex align-items-center text-muted">
                                    <i class="bi bi-calendar-check mr-2" style="font-size: 1.5rem;"></i>
                                    <div>
                                        <small class="d-block font-weight-bold">Fecha Est. Entrega</small>
                                        <span>{{ $servicio->fecha_estimada_entrega ? \Carbon\Carbon::parse($servicio->fecha_estimada_entrega)->format('d/m/Y') : 'No definida' }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4 mb-3">
                                <div class="d-flex align-items-center text-muted">
                                    <i class="bi bi-calendar-x mr-2" style="font-size: 1.5rem;"></i>
                                    <div>
                                        <small class="d-block font-weight-bold">Fecha Finalización</small>
                                        <span>{{ $servicio->fecha_finalizacion ? \Carbon\Carbon::parse($servicio->fecha_finalizacion)->format('d/m/Y H:i') : 'Aún no finalizado' }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <hr>
                            </div>

                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center text-muted">
                                    <i class="bi bi-calendar-plus mr-2" style="font-size: 1.5rem;"></i>
                                    <div>
                                        <small class="d-block font-weight-bold">Fecha de Creación</small>
                                        <span>{{ $servicio->created_at->format('d/m/Y H:i') }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center text-muted">
                                    <i class="bi bi-clock-history mr-2" style="font-size: 1.5rem;"></i>
                                    <div>
                                        <small class="d-block font-weight-bold">Última Actualización</small>
                                        <span>{{ $servicio->updated_at->format('d/m/Y H:i') }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer bg-light d-flex justify-content-between align-items-center py-3">
                        <a href="{{ route($rutaServicio . '.index') }}" class="btn btn-outline-secondary rounded-pill px-4">
                            <i class="bi bi-arrow-left mr-2"></i>Volver al listado
                        </a>
                        <div>
                            @if ($servicio->estado === 'finalizado')
                                <a href="{{ route($esTecnico ? 'tecnico.servicios.pdf' : 'admin.servicios.pdf', $servicio->id) }}"
                                    class="btn btn-info rounded-pill px-4 mr-2" target="_blank">
                                    <i class="bi bi-file-earmark-pdf mr-2"></i>Generar PDF
                                </a>
                            @endif

                            @if ($servicio->estado !== 'finalizado')
                                <a href="{{ route($rutaServicio . '.edit', $servicio->id) }}"
                                    class="btn btn-warning text-dark rounded-pill px-4 mr-2">
                                    <i class="bi bi-pencil-square mr-2"></i>Editar
                                </a>
                            @endif
                            @unless ($esTecnico)
                                <button type="button" class="btn btn-danger rounded-pill px-4"
                                    onclick="confirmarEliminacion('servicios', {{ $servicio->id }}, '{{ $servicio->nombre_servicio }}')">
                                    <i class="bi bi-trash mr-2"></i>Eliminar
                                </button>
                            @endunless
                        </div>

                    </div>
                </div>

                {{-- HISTORIAL --}}
                <div class="card shadow-lg border-0 mt-4" style="border-radius: 20px;">
                    <div class="card-header bg-white py-4">
                        <h4 class="mb-0 font-weight-bold text-dark text-center">
                            <i class="bi bi-clock-history text-info mr-2"></i>Historial del Servicio
                        </h4>
                    </div>
                    <div class="card-body p-4">
                        @forelse ($servicio->historial as $evento)
                            <div class="d-flex border-bottom py-3">
                                <div class="mr-3 text-info"><i class="bi bi-record-circle"></i></div>
                                <div>
                                    <div class="font-weight-bold">
                                        {{ ucfirst(str_replace('_', ' ', $evento->evento)) }}
                                    </div>
                                    @if ($evento->descripcion)
                                        <div class="text-muted">{{ $evento->descripcion }}</div>
                                    @endif
                                    <small class="text-muted">
                                        {{ $evento->usuario?->name ?? 'Sistema' }}
                                        · {{ $evento->created_at->format('d/m/Y H:i') }}
                                    </small>
                                </div>
                            </div>
                        @empty
                            <p class="text-muted text-center mb-0">Aún no hay eventos registrados.</p>
                        @endforelse
                    </div>
                </div>

                {{-- EVIDENCIAS --}}
                <div class="card shadow-lg border-0" style="border-radius: 20px;">
                    <div class="card-header bg-white py-4">
                        <h4 class="mb-0 font-weight-bold text-dark text-center">
                            <i class="bi bi-images text-info mr-2"></i>
                            Evidencias del Servicio
                        </h4>
                    </div>

                    <div class="card-body p-5">
                        @forelse($servicio->evidencias as $index => $evidencia)
                            <div class="evidencia-item mb-4 p-4 rounded" style="background: #f4f7f6;">
                                <div class="row align-items-center">
                                    <div class="col-md-2">
                                        <h5 class="font-weight-bold text-dark mb-0">Evidencia - {{ $index + 1 }}</h5>
                                    </div>
                                    <div class="col-md-4 text-center">
                                        <img src="{{ $evidencia->url }}"
                                            alt="Evidencia {{ $index + 1 }}" class="img-fluid rounded shadow"
                                            style="max-height: 200px; object-fit: contain; cursor: pointer;"
                                            loading="lazy" decoding="async"
                                            onclick="verImagenGrande(this.src, this.alt)">
                                    </div>
                                    <div class="col-md-6">
                                        <p class="text-dark mb-2">
                                            <strong>Descripción:</strong><br>
                                            {{ $evidencia->descripcion_progreso ?: 'Sin descripción' }}
                                        </p>
                                        <small class="text-muted">
                                            <i class="bi bi-clock mr-1"></i>
                                            Subida el: {{ $evidencia->created_at->format('d/m/Y H:i') }}
                                        </small>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-5">
                                <i class="bi bi-image d-block mb-3 text-muted" style="font-size: 3rem;"></i>
                                <p class="text-muted">No hay evidencias registradas para este servicio.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- MODAL VER IMAGEN GRANDE --}}
    <div class="modal fade" id="modalImagenGrande" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content" style="background: transparent; border: none;">
                <div class="modal-body text-center p-0">
                    <button type="button" class="close position-absolute" data-dismiss="modal"
                        style="top: 10px; right: 25px; color: white; opacity: 1; z-index: 10; font-size: 2rem;">
                        <span>&times;</span>
                    </button>
                    <img id="imagenGrande" src="" alt="" class="img-fluid rounded shadow-lg"
                        style="max-height: 80vh;">
                </div>
            </div>
        </div>
    </div>

    {{-- Formulario oculto para eliminar --}}
    @unless ($esTecnico)
        <form id="formEliminar" method="POST" style="display: none;">
            @csrf
            @method('DELETE')
        </form>
    @endunless
@endsection

@section('js')
    @if (session()->has('servicio_pdf_url'))
        <script>
            document.addEventListener("DOMContentLoaded", function () {
                AppUtils.confirm(
                    "Servicio finalizado",
                    "<p>El servicio quedó guardado en el historial.</p><p>¿Deseas abrir ahora el PDF del servicio?</p>",
                    {
                        icon: "success",
                        confirmButtonText: '<i class="bi bi-file-earmark-pdf mr-2"></i>Abrir PDF',
                        confirmButtonColor: "#0f172a",
                        cancelButtonText: "Ahora no",
                    },
                ).then((confirmed) => {
                    if (confirmed) {
                        window.location.assign(@json(session('servicio_pdf_url')));
                    }
                });
            });
        </script>
    @endif
@endsection
