@extends('layouts.auth')

@section('contenido')
    <h4 class="text-center text-white font-weight-bold mb-3 mb-md-4" data-aos="fade-down">
        Registro de Usuario
    </h4>

    <div class="w-100" data-aos="fade-up">

        <form id="registro-clientes" method="POST" action="{{ route('register') }}" enctype="multipart/form-data" data-disable-on-submit>
            @csrf

            <div class="row">
                <div class="col-12 mb-3">
                    <label class="text-muted small">Nombre de Usuario</label>
                    <input type="text" class="form-control @error('usuario') is-invalid @enderror" name="usuario"
                        value="{{ old('usuario') }}" maxlength="255" required>
                    @error('usuario')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>
                <div class="col-12 form-group mb-3">
                    <label class="text-muted small">Nombre(s)</label>
                    <input type="text" class="form-control @error('name') is-invalid @enderror" name="name"
                        value="{{ old('name') }}" required>
                    @error('name')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-12 col-sm-6 form-group mb-3">
                    <label class="text-muted small">Apellido Paterno</label>
                    <input type="text" class="form-control" name="apellido_paterno" value="{{ old('apellido_paterno') }}"
                        required>
                </div>

                <div class="col-12 col-sm-6 form-group mb-3">
                    <label class="text-muted small">Apellido Materno</label>
                    <input type="text" class="form-control" name="apellido_materno"
                        value="{{ old('apellido_materno') }}">
                </div>
            </div>

            <div class="row">
                <div class="col-12 col-sm-7 form-group mb-3">
                    <label class="text-muted small">Documento personal (CI)</label>
                    <input type="text" class="form-control @error('ci_nit') is-invalid @enderror" name="ci_nit"
                        value="{{ old('ci_nit') }}" placeholder="Ej: 10093983">
                    @error('ci_nit')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-12 col-sm-5 form-group mb-3">
                    <label class="text-muted small">Expedido</label>
                    <select name="expedido" class="form-control @error('expedido') is-invalid @enderror">
                        <option value="">Sin departamento</option>
                        <option value="LP" {{ old('expedido') == 'LP' ? 'selected' : '' }}>La Paz</option>
                        <option value="SC" {{ old('expedido') == 'SC' ? 'selected' : '' }}>Santa Cruz</option>
                        <option value="CB" {{ old('expedido') == 'CB' ? 'selected' : '' }}>Cochabamba</option>
                        <option value="OR" {{ old('expedido') == 'OR' ? 'selected' : '' }}>Oruro</option>
                        <option value="PT" {{ old('expedido') == 'PT' ? 'selected' : '' }}>Potosí</option>
                        <option value="CH" {{ old('expedido') == 'CH' ? 'selected' : '' }}>Chuquisaca</option>
                        <option value="TJ" {{ old('expedido') == 'TJ' ? 'selected' : '' }}>Tarija</option>
                        <option value="BE" {{ old('expedido') == 'BE' ? 'selected' : '' }}>Beni</option>
                        <option value="PA" {{ old('expedido') == 'PA' ? 'selected' : '' }}>Pando</option>
                        <option value="EXT" {{ old('expedido') == 'EXT' ? 'selected' : '' }}>Extranjero</option>
                    </select>
                    @error('expedido')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>
                <div class="col-12 col-sm-7 form-group mb-3">
                    <label class="text-muted small">Correo Electrónico</label>
                    <input type="email" class="form-control @error('email') is-invalid @enderror" name="email"
                        value="{{ old('email') }}" required>
                    @error('email')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-12 col-sm-6 form-group mb-3">
                    <label class="text-muted small">Razón social para facturación (opcional)</label>
                    <input type="text" class="form-control @error('razon_social') is-invalid @enderror"
                        name="razon_social" value="{{ old('razon_social') }}">
                    @error('razon_social')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>
                <div class="col-12 col-sm-6 form-group mb-3">
                    <label class="text-muted small">NIT para facturación (opcional)</label>
                    <input type="text" class="form-control @error('nit') is-invalid @enderror" name="nit"
                        value="{{ old('nit') }}">
                    @error('nit')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-12 col-sm-5 form-group mb-3">
                    <label class="text-muted small">Teléfono</label>
                    <input type="text" class="form-control" name="telefono" value="{{ old('telefono') }}">
                </div>
            </div>
            <div class="form-group mb-3">
                <label class="text-muted small">Dirección</label>
                <textarea class="form-control" name="direccion" rows="2">{{ old('direccion') }}</textarea>
            </div>

            <hr class="border-secondary">

            <div class="row">
                <div class="col-12 col-sm-6 form-group mb-3">
                    <label class="text-muted small">Contraseña</label>
                    <x-password-input class="@error('password') is-invalid @enderror" name="password"
                        required autocomplete="new-password" />
                    @error('password')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-12 col-sm-6 form-group mb-4">
                    <label class="text-muted small">Confirmar Contraseña</label>
                    <x-password-input name="password_confirmation" required autocomplete="new-password" />
                </div>
                <div class="col-12 form-group">
                    <label class="text-muted small">Agregar Imagen</label>
                    <input type="file" class="form-control" name="imagen" id="imagen">
                </div>
                <div class="col-12 form-group align-items-center text-center">
                    <img id="preview-imagen" class="img-fluid mt-2 d-none" style="max-height:150px;">
                </div>
            </div>

            <button type="submit" class="btn btn-info btn-block font-weight-bold shadow">
                CREAR MI CUENTA
            </button>
        </form>
    </div>
@endsection

@section('js')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Inicializar preview de imagen en el formulario de registro
            if (typeof AppUtils !== 'undefined' && AppUtils.previewImage) {
                AppUtils.previewImage('imagen', 'preview-imagen', {
                    maxSize: 2 * 1024 * 1024
                });
            }

            // Mostrar nombre de archivo si se utiliza custom-file-input (fallback)
            const fileInput = document.getElementById('imagen');
            if (fileInput) {
                fileInput.addEventListener('change', function(e) {
                    const img = document.getElementById('preview-imagen');
                    if (e.target.files && e.target.files[0]) {
                        const fileName = e.target.files[0].name;
                        // no hay etiqueta por defecto en este formulario, pero puedes mostrar el nombre en consola para debug
                        console.log('Archivo seleccionado:', fileName);
                    }
                });
            }
        });
    </script>
@endsection
