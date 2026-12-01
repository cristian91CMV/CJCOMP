@extends('layouts.base')
@section('contenido')
    @include('layouts.estilo')
    @php
        $isTechnician = $isTechnician ?? false;
        $context = $context ?? null;
        $formAction = $isTechnician ? route('tecnico.clientes.store') : route('admin.clientes.store');
    @endphp

    <div class="hero-custom">
        <div class="container text-center">
            <h1 class="hero-title">NUEVO <span class="text-cyan">CLIENTE</span></h1>
            @if ($isTechnician)
                <p class="lead text-white mt-3">Se generará una contraseña temporal para que el cliente pueda ingresar al sitio.</p>
            @endif
        </div>
    </div>

    <section class="container mt-n5 pb-5">
        <div class="card shadow-lg border-0" style="border-radius: 20px;">
            <div class="card-header bg-white py-4">
                <h4 class="mb-0 font-weight-bold text-dark">
                    <i class="bi bi-person-plus text-info mr-2"></i>Registrar Nuevo Cliente
                </h4>
                <div class="mt-2">
                    <strong class="text-danger">* Campos Obligatorios</strong>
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
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                <form action="{{ $formAction }}" method="POST" enctype="multipart/form-data" data-disable-on-submit>
                    @csrf
                    @if ($isTechnician)
                        <input type="hidden" name="context" value="{{ $context }}">
                    @endif
                    <h5 class="text-dark mb-3">Datos de Acceso</h5>
                    <div class="row">
                        <div class="col-12 col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">
                                    <i class="bi bi-person text-info mr-1"></i>Nombre de cuenta *
                                </label>
                                <input type="text" name="name" class="form-control" required
                                    value="{{ old('name') }}">
                            </div>
                        </div>
                        @unless ($isTechnician)
                        <div class="col-12 col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">
                                    <i class="bi bi-person-badge text-info mr-1"></i>Nombre de Usuario *
                                </label>
                                <input type="text" name="usuario" class="form-control" required
                                    value="{{ old('usuario') }}">
                            </div>
                        </div>
                        @endunless
                        <div class="col-12 col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">
                                    <i class="bi bi-envelope text-info mr-1"></i>Correo Electrónico *
                                </label>
                                <input type="email" name="email" class="form-control" required
                                    value="{{ old('email') }}">
                            </div>
                        </div>
                    </div>
                    @unless ($isTechnician)
                        <div class="row">
                            <div class="col-12 col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-bold">
                                        <i class="bi bi-key text-info mr-1"></i>Contraseña *
                                    </label>
                                    <x-password-input name="password" required autocomplete="new-password" />
                                </div>
                            </div>
                            <div class="col-12 col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-bold">
                                        <i class="bi bi-key-fill text-info mr-1"></i>Confirmar Contraseña *
                                    </label>
                                    <x-password-input name="password_confirmation" required autocomplete="new-password" />
                                </div>
                            </div>
                        </div>
                        @endunless

                    <hr class="my-4">

                    <h5 class="text-dark mb-3">Información Personal</h5>
                    <div class="row">
                        <div class="col-12 col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Nombre *</label>
                                <input type="text" name="nombre" class="form-control" required
                                    value="{{ old('nombre') }}">
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Apellido Paterno *</label>
                                <input type="text" name="apellido_paterno" class="form-control" required
                                    value="{{ old('apellido_paterno') }}">
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Apellido Materno</label>
                                <input type="text" name="apellido_materno" class="form-control"
                                    value="{{ old('apellido_materno') }}">
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Documento personal (CI)</label>
                                <input type="text" name="ci_nit" class="form-control" value="{{ old('ci_nit') }}">
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Expedido</label>
                                <select name="expedido" class="form-control">
                                    <option value="">Sin departamento</option>
                                    <option value="LP" {{ old('expedido') == 'LP' ? 'selected' : '' }}>La Paz</option>
                                    <option value="SC" {{ old('expedido') == 'SC' ? 'selected' : '' }}>Santa Cruz
                                    </option>
                                    <option value="CB" {{ old('expedido') == 'CB' ? 'selected' : '' }}>Cochabamba
                                    </option>
                                    <option value="OR" {{ old('expedido') == 'OR' ? 'selected' : '' }}>Oruro</option>
                                    <option value="PT" {{ old('expedido') == 'PT' ? 'selected' : '' }}>Potosí</option>
                                    <option value="CH" {{ old('expedido') == 'CH' ? 'selected' : '' }}>Chuquisaca
                                    </option>
                                    <option value="TJ" {{ old('expedido') == 'TJ' ? 'selected' : '' }}>Tarija</option>
                                    <option value="BE" {{ old('expedido') == 'BE' ? 'selected' : '' }}>Beni</option>
                                    <option value="PA" {{ old('expedido') == 'PA' ? 'selected' : '' }}>Pando</option>
                                </select>
                            </div>
                        </div>

                    </div>

                    <h5 class="text-dark mb-3">Datos fiscales (opcionales)</h5>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Razón social</label>
                            <input type="text" name="razon_social" class="form-control" value="{{ old('razon_social') }}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>NIT</label>
                            <input type="text" name="nit" class="form-control" value="{{ old('nit') }}">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12 col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">
                                    <i class="bi bi-telephone text-info mr-1"></i>Teléfono
                                </label>
                                <input type="text" name="telefono" class="form-control"
                                    value="{{ old('telefono') }}">
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">
                                    <i class="bi bi-geo-alt text-info mr-1"></i>Dirección
                                </label>
                                <input type="text" name="direccion" class="form-control"
                                    value="{{ old('direccion') }}">
                            </div>
                        </div>
                        @unless ($isTechnician)
                        <div class="col-12 col-md-6">
                            <label class="font-weight-bold">Agregar Imagen: </label>
                            <input type="file" class="form-control" name="imagen" id="imagen"
                                value="{{ old('imagen') }}"> <br>
                            <label class="font-weight-bold">Vista Previa de la imagen: </label><br>
                            <img id="preview-imagen" class="img-fluid mt-2 d-none" style="max-height:100px;">
                        </div>
                        @endunless
                    </div>
            </div>


            <hr class="my-4">

            <div class="text-right">
                <a href="{{ $isTechnician ? ($context === 'servicio' ? route('tecnico.servicios.create') : route('tecnico.ventas.create')) : route('admin.clientes.index') }}" class="btn btn-outline-secondary rounded-pill px-4 mr-2">
                    Cancelar
                </a>
                <button type="submit" class="btn btn-info text-white rounded-pill px-5 shadow-sm font-weight-bold">
                    <i class="bi bi-save mr-2"></i>GUARDAR CLIENTE
                </button>
            </div>
            </form>
        </div>
        </div>
    </section>
@endsection
