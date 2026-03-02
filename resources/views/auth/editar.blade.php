<div class="modal fade" id="modalEditarPerfil" tabindex="-1" role="dialog" aria-modal="true" aria-hidden="false">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content card" style="border: 1px solid #06b6d4;">
            <div class="modal-header border-0 px-3 px-md-4 py-3">
                <h5 class="modal-title text-cyan font-weight-bold">Configuración de Perfil</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body px-3 px-md-4 py-3">
                <!-- Paso 1: Verificar contraseña -->
                <div id="pasoVerificacion">
                    <p class="text-muted small">Por seguridad, confirma tu contraseña actual para continuar.</p>
                    <div class="form-group">
                        <label class="text-white small">Contraseña Actual</label>
                        <input type="password" id="confirm_password_input"
                            class="form-control bg-dark text-white border-secondary">
                        <div id="error-password" class="text-danger small mt-2 d-none">Contraseña incorrecta.</div>
                    </div>
                    <button type="button" onclick="verificarPassword(event)"
                        class="btn btn-info btn-block font-weight-bold">
                        Verificar
                    </button>
                </div>

                @auth
                    <form id="formEdicionPerfil" action="{{ route('profile.update') }}" method="POST"
                        enctype="multipart/form-data" class="d-none">
                        @csrf
                        @method('PUT')

                        @if (auth()->user()->hasRole('cliente'))
                            <div class="form-group">
                                <label class="text-muted small">Nombre de Usuario</label>
                                <input type="text" name="usuario" class="form-control"
                                    value="{{ auth()->user()->cliente->usuario }}" required>
                            </div>
                        @endif
                        @if (auth()->user()->hasRole('cliente') || auth()->user()->hasRole('admin'))
                            <div class="form-group">
                                <label class="text-muted small">Nombre</label>
                                <input type="text" name="name" class="form-control"
                                    value="{{ auth()->user()->cliente->nombre ?? auth()->user()->name }}" required>
                            </div>
                        @endif
                        @if (auth()->user()->cliente)
                            <div class="row">
                                <div class="col-8 col-sm-8">
                                    <div class="form-group">
                                        <label class="text-muted small">CI / NIT</label>
                                        <input type="text" name="ci_nit" class="form-control"
                                            value="{{ auth()->user()->cliente->ci_nit }}" placeholder="Número">
                                    </div>
                                </div>
                                <div class="col-4 col-sm-4">
                                    <div class="form-group">
                                        <label class="text-muted small">Exp.</label>
                                        <select name="expedido" class="form-control">
                                            <option value="">N/A</option>
                                            @foreach (['LP', 'SC', 'CB', 'OR', 'PT', 'CH', 'TJ', 'BE', 'PA', 'EXT'] as $dep)
                                                <option value="{{ $dep }}"
                                                    {{ auth()->user()->cliente->expedido == $dep ? 'selected' : '' }}>
                                                    {{ $dep }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                        @endif
                        <div class="form-group">
                            <label class="text-muted small">Correo</label>
                            <input type="email" name="email" class="form-control" value="{{ auth()->user()->email }}"
                                required>
                        </div>
                        @if (auth()->user()->cliente)
                            <div class="form-group">
                                <label class="text-muted small">Teléfono</label>
                                <input type="text" name="telefono" class="form-control"
                                    value="{{ auth()->user()->cliente->telefono ?? '' }}">
                            </div>

                            <div class="form-group">
                                <label class="text-muted small">Dirección</label>
                                <textarea name="direccion" class="form-control" rows="2">{{ auth()->user()->cliente->direccion ?? '' }}</textarea>
                            </div>
                        @endif
                        <div class="form-group">
                            <label class="text-muted small">Nueva Contraseña (Opcional)</label>
                            <input type="password" name="new_password" id="new_password" class="form-control"
                                placeholder="Dejar en blanco para mantener">
                        </div>

                        <div class="form-group">
                            <label class="text-muted small">Confirmar Nueva Contraseña</label>
                            <input type="password" name="new_password_confirmation" id="new_password_confirmation"
                                class="form-control" placeholder="Confirma la nueva contraseña">
                            <div id="error-new-password" class="text-danger small mt-2 d-none"></div>
                        </div>

                        <div class="form-group">
                            <label class="text-muted small">Imagen Actual</label>
                            <div class="text-center mb-3">
                                <img src="{{ auth()->user()->avatar_url }}" alt="Avatar"
                                    class="img-fluid rounded-circle border border-info" style="max-height:120px;">
                            </div>

                            <label class="text-muted small">Nueva Imagen de Perfil</label>
                            <input type="file" name="imagen" id="editar-imagen" class="form-control">
                            <img id="preview-editar-imagen" class="img-fluid mt-2 d-none" style="max-height:120px;">
                        </div>

                        <button type="submit" class="btn btn-info btn-block font-weight-bold">
                            Guardar Cambios
                        </button>
                    </form>
                @endauth
            </div>
        </div>
    </div>
</div>
