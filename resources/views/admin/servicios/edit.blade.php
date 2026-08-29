@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <div class="hero-custom">
        <div class="shape-blob" style="top: -100px; left: -100px;"></div>
        <div class="container text-center">
            <div class="row justify-content-center">
                <div class="col-lg-10 hero-content" data-aos="fade-down">
                    <h1 class="hero-title">EDITAR <span class="text-cyan">SERVICIO</span></h1>
                    <p class="lead opacity-75 mt-4 text-white">Modifica la información del servicio y gestiona evidencias</p>
                </div>
            </div>
        </div>
    </div>

    <section class="container mt-n5 pb-5">
        <div class="row justify-content-center">
            <div class="col-lg-12" data-aos="fade-up">

                {{-- SECCIÓN 1: EDICIÓN DEL SERVICIO --}}
                <div class="card shadow-lg border-0 mb-4" style="border-radius: 20px;">
                    <div class="card-header bg-white py-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <h4 class="mb-0 font-weight-bold text-dark">
                                <i class="bi bi-pencil-square text-warning mr-2"></i>
                                Editar Servicio
                            </h4>
                            <a href="{{ route('admin.servicios.index') }}" class="btn btn-outline-secondary rounded-pill">
                                <i class="bi bi-arrow-left mr-2"></i>Volver
                            </a>
                        </div>
                    </div>

                    <div class="card-body p-5">
                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible fade show">
                                <i class="bi bi-check-circle-fill mr-2"></i>{{ session('success') }}
                                <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger alert-dismissible fade show">
                                <i class="bi bi-exclamation-triangle-fill mr-2"></i>
                                <strong>Errores encontrados:</strong>
                                <ul class="mb-0 mt-2">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                                <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                            </div>
                        @endif

                        <form id="formEditarServicio" action="{{ route('admin.servicios.update', $servicio->id) }}"
                            method="POST">
                            @csrf
                            @method('PUT')

                            <div class="row">
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-tools text-info mr-1"></i>Nombre del Servicio
                                            <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" name="nombre_servicio" class="form-control form-control-lg"
                                            value="{{ old('nombre_servicio', $servicio->nombre_servicio) }}" required>
                                    </div>

                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-textarea-t text-info mr-1"></i>Descripción
                                        </label>
                                        <textarea name="descripcion" rows="4" class="form-control">{{ old('descripcion', $servicio->descripcion) }}</textarea>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">
                                                    <i class="bi bi-person-badge text-info mr-1"></i>Cliente
                                                </label>
                                                <select name="cliente_id" class="form-control" required>
                                                    @foreach ($clientes as $cliente)
                                                        <option value="{{ $cliente->id }}"
                                                            {{ $servicio->cliente_id == $cliente->id ? 'selected' : '' }}>
                                                            {{ $cliente->nombre }} {{ $cliente->apellido_paterno }}
                                                            {{ $cliente->apellido_materno ?? '' }}
                                                            ({{ $cliente->user->email ?? '' }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">
                                                    <i class="bi bi-flag-fill text-warning mr-1"></i>Estado
                                                </label>
                                                <select name="estado" id="estadoServicio" class="form-control">
                                                    @foreach (['pendiente', 'iniciado', 'en_progreso', 'completado', 'finalizado'] as $estado)
                                                        <option value="{{ $estado }}"
                                                            {{ $servicio->estado === $estado ? 'selected' : '' }}>
                                                            {{ strtoupper(str_replace('_', ' ', $estado)) }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">
                                                    <i class="bi bi-calendar-event text-info mr-1"></i>Fecha Agendada
                                                </label>
                                                <input type="date" name="fecha_agendada" class="form-control"
                                                    value="{{ old('fecha_agendada', $servicio->fecha_agendada ? \Carbon\Carbon::parse($servicio->fecha_agendada)->format('Y-m-d') : '') }}"
                                                    required>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">
                                                    <i class="bi bi-calendar-check text-warning mr-1"></i>Fecha Est. Entrega
                                                </label>
                                                <input type="date" name="fecha_estimada_entrega" class="form-control"
                                                    value="{{ old('fecha_estimada_entrega', $servicio->fecha_estimada_entrega ? \Carbon\Carbon::parse($servicio->fecha_estimada_entrega)->format('Y-m-d') : '') }}">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-currency-dollar text-success mr-1"></i>Costo del Servicio (Bs)
                                        </label>
                                        <input type="number" name="costo_servicio" step="0.01" min="0"
                                            class="form-control"
                                            value="{{ old('costo_servicio', $servicio->costo_servicio) }}">
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="card" style="background: #f4f7f6;">
                                        <div class="card-body">
                                            <h6 class="font-weight-bold text-dark mb-3">
                                                <i class="bi bi-info-circle text-info mr-1"></i>Información
                                            </h6>
                                            <p class="small text-dark mb-2">
                                                <strong>ID:</strong> #{{ $servicio->id }}
                                            </p>
                                            <p class="small text-dark mb-2">
                                                <strong>Creado:</strong> {{ $servicio->created_at->format('d/m/Y H:i') }}
                                            </p>
                                            <p class="small text-dark mb-2">
                                                <strong>Actualizado:</strong>
                                                {{ $servicio->updated_at->format('d/m/Y H:i') }}
                                            </p>
                                            @if ($servicio->fecha_finalizacion)
                                                <p class="small text-dark mb-0">
                                                    <strong>Finalizado:</strong>
                                                    {{ \Carbon\Carbon::parse($servicio->fecha_finalizacion)->format('d/m/Y H:i') }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr class="my-4">

                            <div class="text-right">
                                <a href="{{ route('admin.servicios.index') }}"
                                    class="btn btn-outline-secondary rounded-pill px-4 mr-2">
                                    Cancelar
                                </a>
                                <button type="submit"
                                    class="btn btn-warning text-dark rounded-pill px-5 shadow-sm font-weight-bold">
                                    <i class="bi bi-save mr-2"></i>ACTUALIZAR SERVICIO
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- SECCIÓN 2: GESTIÓN DE EVIDENCIAS --}}
                <div class="card shadow-lg border-0" style="border-radius: 20px;">
                    <div class="card-header bg-white py-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <h4 class="mb-0 font-weight-bold text-dark text-center flex-grow-1">
                                <i class="bi bi-images text-info mr-2"></i>
                                {{ $servicio->nombre_servicio }}
                            </h4>
                            <a href="{{ route('admin.evidencias.create', $servicio->id) }}"
                                class="btn btn-info text-white rounded-pill px-4 shadow-sm font-weight-bold" <i
                                class="bi bi-plus-circle mr-2"></i>AGREGAR EVIDENCIA>
                            </a>
                        </div>
                    </div>

                    <div class="card-body p-5">
                        <div id="contenedorEvidencias">
                            @forelse($servicio->evidencias as $index => $evidencia)
                                <div class="evidencia-item mb-4 p-4 rounded" style="background: #f4f7f6;"
                                    data-evidencia-id="{{ $evidencia->id }}">
                                    <div class="row align-items-center">
                                        <div class="col-md-2">
                                            <h5 class="font-weight-bold text-dark mb-0">Evidencia - {{ $index + 1 }}
                                            </h5>
                                        </div>
                                        <div class="col-md-4 text-center">
                                            <img src="{{ asset('storage/evidencias/' . $evidencia->archivo_ruta) }}"
                                                alt="Evidencia {{ $index + 1 }}" class="img-fluid rounded shadow"
                                                style="max-height: 200px; object-fit: contain; cursor: pointer;"
                                                onclick="verImagenGrande('{{ asset('storage/evidencias/' . $evidencia->archivo_ruta) }}', 'Evidencia {{ $index + 1 }}')">
                                        </div>
                                        <div class="col-md-5">
                                            <p class="text-dark mb-0">
                                                <strong>Descripción:</strong><br>
                                                {{ $evidencia->descripcion_progreso ?: 'Sin descripción' }}
                                            </p>
                                            <small class="text-muted">
                                                <i class="bi bi-clock mr-1"></i>
                                                {{ $evidencia->created_at->format('d/m/Y H:i') }}
                                            </small>
                                        </div>
                                        <div class="col-md-1 text-right">
                                            <form method="POST" id="formEliminarEvidencia{{ $evidencia->id }}"
                                                action="{{ route('admin.evidencias.destroy', $evidencia->id) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button" class="btn btn-sm btn-outline-danger"
                                                    title="Eliminar evidencia"
                                                    onclick="eliminarEvidencia({{ $evidencia->id }})"><i
                                                        class="bi bi-trash"></i></button>
                                            </form>
                                            <button type="button" class="btn btn-sm btn-outline-info"
                                                title="Editar evidencia"
                                                onclick="window.location.href='{{ route('admin.evidencias.edit', $evidencia->id) }}'"><i
                                                    class="bi bi-pencil-square"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-5" id="mensajeSinEvidencias">
                                    <i class="bi bi-image d-block mb-3 text-muted" style="font-size: 3rem;"></i>
                                    <p class="text-muted">No hay evidencias registradas para este servicio.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>



    {{-- MODAL VER IMAGEN GRANDE --}}
    <div class="modal fade" id="modalImagenGrande" tabindex="-1" role="dialog" aria-labelledby="modalImagenLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content" style="background: transparent; border: none;">
                <div class="modal-body text-center p-0">
                    <button type="button" class="close position-absolute" data-dismiss="modal" aria-label="Cerrar"
                        style="top: 10px; right: 25px; color: white; opacity: 1; z-index: 10; font-size: 2rem;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <img id="imagenGrande" src="" alt="" class="img-fluid rounded shadow-lg"
                        style="max-height: 80vh;">
                </div>
            </div>
        </div>
    </div>

    <input type="hidden" id="servicioId" value="{{ $servicio->id }}">
    <input type="hidden" id="estadoOriginal" value="{{ $servicio->estado }}">

@endsection

@section('js')
    <script src="{{ asset('assets/js/servicios/servicios.js') }}"></script>
    <script src="{{ asset('assets/js/evidencias/evidencias.js') }}"></script>
@endsection
