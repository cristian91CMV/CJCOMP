@extends('layouts.base')
@section('contenido')
    @include('layouts.estilo')

    <div class="hero-custom">
        <div class="shape-blob" style="top: -100px; left: -100px;"></div>
        <div class="container text-center">
            <div class="row justify-content-center">
                <div class="col-lg-10 hero-content" data-aos="fade-down">
                    <h1 class="hero-title">NUEVO <span class="text-cyan">USUARIO</span></h1>
                </div>
            </div>
        </div>
    </div>

    <section class="container mt-n5 pb-5">
        <div class="card shadow-lg border-0" style="border-radius: 20px;">
            <div class="card-header bg-white py-4">
                <h4 class="mb-0 font-weight-bold text-dark">
                    <i class="bi bi-person-plus text-info mr-2"></i>Agregar Usuario o Cliente como Admin
                </h4>
            </div>
            <div class="card-body p-5">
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

                <!-- Tabs para seleccionar opción -->
                <ul class="nav nav-tabs mb-4" id="usuarioTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="nuevo-tab" data-toggle="tab" data-target="#nuevo"
                            type="button" role="tab" aria-controls="nuevo" aria-selected="true">
                            <i class="bi bi-person-plus mr-2"></i>Crear Nuevo Usuario
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="cliente-tab" data-toggle="tab" data-target="#cliente"
                            type="button" role="tab" aria-controls="cliente" aria-selected="false">
                            <i class="bi bi-person-check mr-2"></i>Convertir Cliente en Admin
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="usuarioTabContent">
                    <!-- Tab 1: Crear Nuevo Usuario -->
                    <div class="tab-pane fade show active" id="nuevo" role="tabpanel" aria-labelledby="nuevo-tab">
                        <form action="{{ route('admin.usuarios.store') }}" method="POST">
                            @csrf
                            <input type="hidden" name="tipo_usuario" value="nuevo">

                            <div class="row">
                                <div class="col-12 col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-person text-info mr-1"></i>Nombre Completo *
                                        </label>
                                        <input type="text" name="name"
                                            class="form-control @error('name') is-invalid @enderror"
                                            placeholder="Ej: Juan Pérez" value="{{ old('name') }}" required>
                                        @error('name')
                                            <span class="invalid-feedback d-block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-12 col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-envelope text-info mr-1"></i>Correo Electrónico *
                                        </label>
                                        <input type="email" name="email"
                                            class="form-control @error('email') is-invalid @enderror"
                                            placeholder="ejemplo@correo.com" value="{{ old('email') }}" required>
                                        @error('email')
                                            <span class="invalid-feedback d-block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-12 col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-key text-info mr-1"></i>Contraseña *
                                        </label>
                                        <input type="password" name="password"
                                            class="form-control @error('password') is-invalid @enderror" required>
                                        <small class="form-text text-muted">Mínimo 8 caracteres</small>
                                        @error('password')
                                            <span class="invalid-feedback d-block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-12 col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-key-fill text-info mr-1"></i>Confirmar Contraseña *
                                        </label>
                                        <input type="password" name="password_confirmation"
                                            class="form-control @error('password_confirmation') is-invalid @enderror"
                                            required>
                                        @error('password_confirmation')
                                            <span class="invalid-feedback d-block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <hr class="my-4">

                            <div class="row">
                                <div class="col-12">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-shield-lock text-info mr-1"></i>Rol *
                                        </label>
                                        <select name="rol"
                                            class="form-control @error('rol') is-invalid @enderror" required>
                                            <option value="">-- Seleccione un rol --</option>
                                            @foreach ($roles as $rol)
                                                <option value="{{ $rol->name }}"
                                                    {{ old('rol') == $rol->name ? 'selected' : '' }}>
                                                    {{ ucfirst($rol->name) }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('rol')
                                            <span class="invalid-feedback d-block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="text-right mt-5">
                                <a href="{{ route('admin.usuarios.index') }}"
                                    class="btn btn-outline-secondary rounded-pill px-4 mr-2">
                                    Cancelar
                                </a>
                                <button type="submit"
                                    class="btn btn-info text-white rounded-pill px-5 shadow-sm font-weight-bold">
                                    <i class="bi bi-save mr-2"></i>GUARDAR USUARIO
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Tab 2: Convertir Cliente en Admin -->
                    <div class="tab-pane fade" id="cliente" role="tabpanel" aria-labelledby="cliente-tab">
                        <form action="{{ route('admin.usuarios.store') }}" method="POST">
                            @csrf
                            <input type="hidden" name="tipo_usuario" value="cliente">

                            <div class="row">
                                <div class="col-12">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-person-check text-info mr-1"></i>Seleccionar Cliente *
                                        </label>
                                        <select name="cliente_id"
                                            class="form-control @error('cliente_id') is-invalid @enderror" required>
                                            <option value="">-- Seleccione un cliente --</option>
                                            @foreach ($clientes as $cliente)
                                                <option value="{{ $cliente->id }}"
                                                    {{ old('cliente_id') == $cliente->id ? 'selected' : '' }}>
                                                    {{ $cliente->nombre }} {{ $cliente->apellido_paterno }}
                                                    ({{ $cliente->user->email ?? 'sin email' }})
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('cliente_id')
                                            <span class="invalid-feedback d-block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <hr class="my-4">

                            <div class="row">
                                <div class="col-12">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-shield-lock text-info mr-1"></i>Rol (Opcional)
                                        </label>
                                        <select name="rol"
                                            class="form-control @error('rol') is-invalid @enderror">
                                            <option value="">-- Sin rol especial --</option>
                                            @foreach ($roles as $rol)
                                                <option value="{{ $rol->name }}"
                                                    {{ old('rol') == $rol->name ? 'selected' : '' }}>
                                                    {{ ucfirst($rol->name) }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <small class="form-text text-muted">Si dejas vacío, no se asignará rol adicional.</small>
                                        @error('rol')
                                            <span class="invalid-feedback d-block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-info mt-4" role="alert">
                                <i class="bi bi-info-circle-fill mr-2"></i>
                                <strong>Nota:</strong> El cliente mantendrá su cuenta actual y se le asignará el rol
                                seleccionado.
                            </div>

                            <div class="text-right mt-5">
                                <a href="{{ route('admin.usuarios.index') }}"
                                    class="btn btn-outline-secondary rounded-pill px-4 mr-2">
                                    Cancelar
                                </a>
                                <button type="submit"
                                    class="btn btn-info text-white rounded-pill px-5 shadow-sm font-weight-bold">
                                    <i class="bi bi-save mr-2"></i>ASIGNAR ROL
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

