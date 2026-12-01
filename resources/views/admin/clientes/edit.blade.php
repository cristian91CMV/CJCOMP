@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <div class="hero-custom">
        <div class="shape-blob" style="top:-100px; left:-100px;"></div>

        <div class="container text-center">
            <div class="row justify-content-center">
                <div class="col-lg-10 hero-content" data-aos="fade-down">

                    <h1 class="hero-title">
                        EDITAR <span class="text-cyan">CLIENTE</span>
                    </h1>

                    <p class="lead opacity-75 mt-4 text-white">
                        Modifica la información del cliente
                    </p>

                </div>
            </div>
        </div>
    </div>

    <section class="container mt-n5 pb-5">
        <div class="row justify-content-center">
            <div class="col-lg-10" data-aos="fade-up">

                <div class="card shadow-lg border-0" style="border-radius:20px;">

                    <div class="card-header py-4">
                        <div class="d-flex justify-content-between align-items-center">

                            <h4 class="font-weight-bold text-warning mb-0">
                                <i class="bi bi-pencil-square mr-2"></i>
                                Editar Cliente
                            </h4>

                            <a href="{{ route('admin.clientes.index') }}" class="btn btn-outline-secondary rounded-pill">
                                Volver
                            </a>

                        </div>
                    </div>

                    <div class="card-body p-5">

                        <form method="POST" action="{{ route('admin.clientes.update', $cliente->id) }}" data-disable-on-submit
                            enctype="multipart/form-data">

                            @csrf
                            @method('PUT')

                            <div class="row">

                                {{-- Avatar --}}
                                <div class="col-md-4 text-center">

                                    <img id="previewAvatar"
                                        src="{{ $cliente->avatar ? asset('storage/perfiles/clientes/' . $cliente->avatar) : asset('assets/img/default-user.png') }}"
                                        class="rounded-circle shadow mb-3"
                                        style="width:180px;height:180px;object-fit:cover;">

                                    <input type="file" name="imagen" class="form-control-file"
                                        onchange="previewImage(event)">

                                </div>

                                {{-- Datos --}}
                                <div class="col-md-8">

                                    <div class="form-group">
                                        <input type="hidden" name="name" class="form-control"
                                            value="{{ old('name', $cliente->name) }}" required>
                                    </div>

                                    <div class="form-group">
                                        <label>Nombre de Usuario</label>
                                        <input type="text" name="usuario" class="form-control"
                                            value="{{ old('usuario', $cliente->username) }}" required>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 form-group">
                                            <label>Razón social para facturación</label>
                                            <input type="text" name="razon_social" class="form-control"
                                                value="{{ old('razon_social', $cliente->cliente->datosFiscales?->razon_social) }}">
                                        </div>
                                        <div class="col-md-6 form-group">
                                            <label>NIT para facturación</label>
                                            <input type="text" name="nit" class="form-control"
                                                value="{{ old('nit', $cliente->cliente->datosFiscales?->nit) }}">
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label>Email</label>
                                        <input type="email" name="email" class="form-control"
                                            value="{{ old('email', $cliente->email) }}" required>
                                    </div>

                                    <div class="form-group">
                                        <label>Nueva contraseña</label>
                                        <x-password-input name="password" autocomplete="new-password" />
                                        <small class="text-muted">Opcional</small>
                                    </div>

                                    <div class="form-group">
                                        <label>Confirmar contraseña</label>
                                        <x-password-input name="password_confirmation" autocomplete="new-password" />
                                    </div>

                                    <hr>

                                    <div class="row">

                                        <div class="col-md-6 form-group">
                                            <label>Nombre</label>
                                            <input type="text" name="nombre" class="form-control"
                                                value="{{ old('nombre', $cliente->cliente->nombre) }}" required>
                                        </div>

                                        <div class="col-md-6 form-group">
                                            <label>Apellido paterno</label>
                                            <input type="text" name="apellido_paterno" class="form-control"
                                                value="{{ old('apellido_paterno', $cliente->cliente->apellido_paterno) }}"
                                                required>
                                        </div>

                                    </div>

                                    <div class="form-group">
                                        <label>Apellido materno</label>
                                        <input type="text" name="apellido_materno" class="form-control"
                                            value="{{ old('apellido_materno', $cliente->cliente->apellido_materno) }}">
                                    </div>

                                    <div class="form-group">
                                        <label>Documento personal (CI)</label>
                                        <input type="text" name="ci_nit" class="form-control"
                                            value="{{ old('ci_nit', $cliente->cliente->ci_nit) }}">
                                    </div>

                                    <div class="form-group">
                                        <label>Expedido</label>
                                        <select name="expedido" class="form-control">
                                            <option value="">Sin departamento</option>
                                            <option value="LP" {{ old('expedido', $cliente->cliente->expedido) == 'LP' ? 'selected' : '' }}>La Paz</option>
                                            <option value="SC" {{ old('expedido', $cliente->cliente->expedido) == 'SC' ? 'selected' : '' }}>Santa Cruz</option>
                                            <option value="CB" {{ old('expedido', $cliente->cliente->expedido) == 'CB' ? 'selected' : '' }}>Cochabamba</option>
                                            <option value="OR" {{ old('expedido', $cliente->cliente->expedido) == 'OR' ? 'selected' : '' }}>Oruro</option>
                                            <option value="PT" {{ old('expedido', $cliente->cliente->expedido) == 'PT' ? 'selected' : '' }}>Potosí</option>
                                            <option value="CH" {{ old('expedido', $cliente->cliente->expedido) == 'CH' ? 'selected' : '' }}>Chuquisaca</option>
                                            <option value="TJ" {{ old('expedido', $cliente->cliente->expedido) == 'TJ' ? 'selected' : '' }}>Tarija</option>
                                            <option value="BE" {{ old('expedido', $cliente->cliente->expedido) == 'BE' ? 'selected' : '' }}>Beni</option>
                                            <option value="PA" {{ old('expedido', $cliente->cliente->expedido) == 'PA' ? 'selected' : '' }}>Pando</option>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label>Teléfono</label>
                                        <input type="text" name="telefono" class="form-control"
                                            value="{{ old('telefono', $cliente->cliente->telefono) }}">
                                    </div>

                                    <div class="form-group">
                                        <label>Dirección</label>
                                        <textarea name="direccion" class="form-control" rows="3">{{ old('direccion', $cliente->cliente->direccion) }}</textarea>
                                    </div>

                                </div>
                            </div>

                            <hr>

                            <div class="text-right">

                                <a href="{{ route('admin.clientes.index') }}"
                                    class="btn btn-outline-secondary rounded-pill px-4 mr-2">
                                    Cancelar
                                </a>

                                <button class="btn btn-warning rounded-pill px-5">
                                    Actualizar Cliente
                                </button>

                            </div>

                        </form>

                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection


@section('js')
    <script>
        function previewImage(e) {
            const reader = new FileReader();
            reader.onload = function() {
                document.getElementById('previewAvatar').src = reader.result;
            }
            reader.readAsDataURL(e.target.files[0]);
        }
    </script>
@endsection
