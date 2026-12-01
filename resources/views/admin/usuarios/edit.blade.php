@extends('layouts.base')
@section('contenido')
    @include('layouts.estilo')

    <div class="hero-custom">
        <div class="shape-blob" style="top: -100px; left: -100px;"></div>
        <div class="container text-center">
            <div class="row justify-content-center">
                <div class="col-lg-10 hero-content" data-aos="fade-down">
                    <h1 class="hero-title">EDITAR <span class="text-cyan">USUARIO</span></h1>
                </div>
            </div>
        </div>
    </div>

    <section class="container mt-n5 pb-5">
        <div class="card shadow-lg border-0" style="border-radius: 20px;">
            <div class="card-header bg-white py-4">
                <h4 class="mb-0 font-weight-bold text-dark">
                    <i class="bi bi-pencil-square text-info mr-2"></i>Editar Usuario: {{ $usuario->name }}
                </h4>
                <div class="mt-2">
                    <strong class="text-danger">* Campos Obligatorios</strong>
                </div>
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

                <form action="{{ route('admin.usuarios.update', $usuario) }}" method="POST" data-disable-on-submit>
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <div class="col-12 col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">
                                    <i class="bi bi-person text-info mr-1"></i>Nombre Completo *
                                </label>
                                <input type="text" name="name"
                                    class="form-control @error('name') is-invalid @enderror" placeholder="Ej: Juan Pérez"
                                    value="{{ old('name', $usuario->name) }}" required>
                                @error('name')
                                    <span class="invalid-feedback d-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">
                                    <i class="bi bi-person-badge text-info mr-1"></i>Nombre de Usuario
                                </label>
                                <input type="text" name="usuario"
                                    class="form-control @error('usuario') is-invalid @enderror"
                                    value="{{ old('usuario', $usuario->username) }}">
                                @error('usuario')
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
                                    placeholder="ejemplo@correo.com" value="{{ old('email', $usuario->email) }}" required>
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
                                    <i class="bi bi-key text-info mr-1"></i>Nueva Contraseña (Opcional)
                                </label>
                                <x-password-input name="password"
                                    class="@error('password') is-invalid @enderror" autocomplete="new-password" />
                                <small class="form-text text-muted">Dejar en blanco para mantener la contraseña actual.
                                    Mínimo 8 caracteres si deseas cambiar.</small>
                                @error('password')
                                    <span class="invalid-feedback d-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">
                                    <i class="bi bi-key-fill text-info mr-1"></i>Confirmar Nueva Contraseña
                                </label>
                                <x-password-input name="password_confirmation"
                                    class="@error('password_confirmation') is-invalid @enderror"
                                    autocomplete="new-password" />
                                @error('password_confirmation')
                                    <span class="invalid-feedback d-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <h5 class="text-dark mb-3">Rol del Usuario</h5>
                    <div class="row">
                        <div class="col-12">
                            <div class="form-group">
                                <label class="font-weight-bold">
                                    <i class="bi bi-shield-lock text-info mr-1"></i>Rol *
                                </label>
                                @if ($usuario->id === auth()->id())
                                    <input type="hidden" name="rol" value="{{ $usuario->roles->first()?->name }}">
                                @endif
                                <select name="rol" class="form-control @error('rol') is-invalid @enderror"
                                    @disabled($usuario->id === auth()->id()) required>
                                    <option value="">-- Seleccione un rol --</option>
                                    @foreach ($roles as $rol)
                                        <option value="{{ $rol->name }}"
                                            {{ $usuario->roles->contains('name', $rol->name) ? 'selected' : '' }}>
                                            {{ match ($rol->name) { 'admin' => 'Administrador', 'tecnico' => 'Técnico', 'cliente' => 'Cliente', default => ucfirst($rol->name) } }}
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
                        <button type="submit" class="btn btn-info text-white rounded-pill px-5 shadow-sm font-weight-bold">
                            <i class="bi bi-save mr-2"></i>ACTUALIZAR USUARIO
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
