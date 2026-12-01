@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')
    @php
        $isTechnician = $isTechnician ?? false;
        $formAction = $isTechnician ? route('tecnico.servicios.store') : route('admin.servicios.store');
        $indexRoute = $isTechnician ? route('tecnico.servicios.index') : route('admin.servicios.index');
        $fechaMinima = today()->toDateString();
        $fechaMaxima = today()->addYear()->toDateString();
    @endphp

    <div class="hero-custom">
        <div class="shape-blob" style="top: -100px; left: -100px;"></div>
        <div class="container text-center">
            <div class="row justify-content-center">
                <div class="col-lg-10 hero-content" data-aos="fade-down">
                    <h1 class="hero-title">CREAR <span class="text-cyan">SERVICIO</span></h1>
                    <p class="lead opacity-75 mt-4 text-white">Registra un nuevo servicio técnico asignado a un cliente
                        específico.</p>
                </div>
            </div>
        </div>
    </div>

    <section class="container mt-n5 pb-5">
        <div class="row justify-content-center">
            <div class="col-lg-10" data-aos="fade-up">
                <div class="card shadow-lg border-0" style="border-radius: 20px;">
                    <div class="card-header bg-white py-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <h4 class="mb-0 font-weight-bold text-dark">
                                <i class="bi bi-plus-circle-fill text-info mr-2"></i>
                                Nuevo Servicio Técnico
                            </h4>
                            <a href="{{ $indexRoute }}" class="btn btn-outline-secondary rounded-pill">
                                <i class="bi bi-arrow-left mr-2"></i>Volver
                            </a>
                        </div>
                    </div>

                    <div class="card-body p-5">
                        @if (session('generated_credentials'))
                            <div class="alert alert-warning" role="alert">
                                <strong>Credenciales temporales del cliente</strong>
                                <div>Correo: <code>{{ session('generated_credentials.email') }}</code></div>
                                <div>Contraseña: <code>{{ session('generated_credentials.password') }}</code></div>
                                <small>Entrégalas al cliente ahora; no se volverán a mostrar.</small>
                            </div>
                        @endif
                        @if ($errors->any())
                            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                                <i class="bi bi-exclamation-triangle-fill mr-2"></i>
                                <strong>Errores encontrados:</strong>
                                <ul class="mb-0 mt-2">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                                <button type="button" class="close" data-dismiss="alert">
                                    <span>&times;</span>
                                </button>
                            </div>
                        @endif

                        <form action="{{ $formAction }}" method="POST">
                            @csrf

                            <div class="row">
                                <div class="col-12 col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-tools text-info mr-1"></i>Nombre del Servicio
                                            <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" name="nombre_servicio" class="form-control form-control-lg"
                                            placeholder="Ej: Reparación de Laptop HP" value="{{ old('nombre_servicio') }}"
                                            required>
                                    </div>

                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-person-badge text-info mr-1"></i>Seleccionar Cliente
                                            <span class="text-danger">*</span>
                                        </label>
                                        <select name="cliente_id" class="form-control" required>
                                            <option value="" disabled @selected(old('cliente_id', $selectedClienteId) === null)>-- Seleccione un cliente --</option>
                                            @foreach ($clientes as $cliente)
                                                <option value="{{ $cliente->id }}"
                                                    @selected(old('cliente_id', $selectedClienteId) == $cliente->id)>
                                                    {{ $cliente->nombre }} {{ $cliente->apellido_paterno }}
                                                    {{ $cliente->apellido_materno ?? '' }}
                                                    ({{ $cliente->user->email ?? '' }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <small class="form-text text-muted">Solo se listan clientes registrados.</small>
                                        @if ($isTechnician)
                                            <a class="btn btn-sm btn-outline-info mt-2"
                                                href="{{ route('tecnico.clientes.create', ['context' => 'servicio']) }}">
                                                <i class="bi bi-person-plus mr-1"></i>Registrar cliente
                                            </a>
                                        @endif
                                    </div>

                                    @unless ($isTechnician)
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-person-gear text-info mr-1"></i>Técnico responsable
                                        </label>
                                        <select name="tecnico_id" class="form-control">
                                            <option value="">Sin asignar</option>
                                            @foreach ($tecnicos as $tecnico)
                                                <option value="{{ $tecnico->id }}"
                                                    @selected(old('tecnico_id') == $tecnico->id)>
                                                    {{ $tecnico->name }} ({{ $tecnico->email }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @endunless

                                    @unless ($isTechnician)
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-flag text-info mr-1"></i>Estado Inicial
                                        </label>
                                        <select name="estado" class="form-control">
                                            <option value="pendiente" selected>Pendiente</option>
                                            <option value="iniciado">Iniciado</option>
                                            <option value="en_progreso">En progreso</option>
                                        </select>
                                    </div>
                                    @endunless
                                </div>

                                <div class="col-12 col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-calendar-check text-info mr-1"></i>Fecha Agendada
                                            <span class="text-danger">*</span>
                                        </label>
                                        <input type="date" id="fecha_agendada" name="fecha_agendada" class="form-control"
                                            min="{{ $fechaMinima }}" max="{{ $fechaMaxima }}"
                                            value="{{ old('fecha_agendada', $fechaMinima) }}" required>
                                    </div>

                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-calendar-event text-warning mr-1"></i>Fecha Estimada de Entrega
                                        </label>
                                        <input type="date" id="fecha_estimada_entrega" name="fecha_estimada_entrega"
                                            class="form-control" min="{{ old('fecha_agendada', $fechaMinima) }}"
                                            max="{{ $fechaMaxima }}" value="{{ old('fecha_estimada_entrega') }}">
                                        <small class="form-text text-muted">Fecha aproximada de finalización del
                                            servicio.</small>
                                    </div>

                                    @unless ($isTechnician)
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-cash-coin text-success mr-1"></i>Costo Estimado (Bs)
                                        </label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text bg-light">Bs</span>
                                            </div>
                                            <input type="number" step="0.01" min="0" name="costo_servicio"
                                                class="form-control" placeholder="0.00"
                                                value="{{ old('costo_servicio') }}">
                                        </div>
                                    </div>
                                    @endunless
                                </div>

                                <div class="col-12 mt-3">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-chat-left-text text-info mr-1"></i>Descripción y Notas Técnicas
                                        </label>
                                        <textarea name="descripcion" class="form-control" rows="4"
                                            placeholder="Escriba aquí los detalles iniciales del problema o requerimiento...">{{ old('descripcion') }}</textarea>
                                    </div>
                                </div>
                            </div>

                            <hr class="my-4">

                            <div class="alert alert-info">
                                <i class="bi bi-info-circle mr-2"></i>
                                <strong>Nota:</strong>
                                @if ($isTechnician)
                                    El servicio quedará pendiente, asignado a tu cuenta y sin costo registrado. Las evidencias se agregarán después.
                                @else
                                    Las evidencias fotográficas del servicio se agregarán posteriormente en la sección de edición.
                                @endif
                            </div>

                            <div class="text-right">
                                <a href="{{ $indexRoute }}"
                                    class="btn btn-outline-secondary rounded-pill px-4 mr-2">
                                    <i class="bi bi-x-circle mr-2"></i>Cancelar
                                </a>
                                <button type="submit"
                                    class="btn btn-info text-white rounded-pill px-5 shadow-sm font-weight-bold">
                                    <i class="bi bi-save mr-2"></i>GUARDAR SERVICIO
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
