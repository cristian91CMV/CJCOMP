@extends('layouts.base')
@section('contenido')
    @include('layouts.estilo')
    @php
        $esTecnico = auth()->user()->hasRole('tecnico');
        $rutaServicio = $esTecnico ? 'tecnico.servicios' : 'admin.servicios';
        $rutaEvidencias = $esTecnico ? 'tecnico.evidencias' : 'admin.evidencias';
    @endphp
    <div class="container py-4">
        <div class="card shadow border-0 rounded-lg">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-pencil-square text-info mr-2"></i>Editar evidencia - Servicio
                    #{{ $evidencia->servicio_id }}</h5>
                <a href="{{ route($rutaServicio . '.edit', $evidencia->servicio_id) }}"
                    class="btn btn-outline-secondary btn-sm rounded-pill">
                    <i class="bi bi-arrow-left mr-1"></i>Volver al servicio
                </a>
            </div>
            <div class="card-body p-4">
                <form action="{{ route($rutaEvidencias . '.update', $evidencia) }}" method="POST"
                    enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="form-group">
                        <label class="font-weight-bold">Imagen actual</label>
                        <div class="mb-2">
                            <img src="{{ $evidencia->url }}" alt="Evidencia" class="img-fluid rounded shadow"
                                style="max-height: 200px;" id="imgPreviewEvidencia">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Cambiar imagen (opcional)</label>
                        <input type="file" name="imagen" class="form-control-file" accept="image/*" id="inputEvidencia">
                        <small class="form-text text-muted">JPG, JPEG, PNG. Máx 2MB. Dejar vacío para mantener la
                            actual.</small>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Descripción del progreso</label>
                        <textarea name="descripcion_progreso" class="form-control" rows="3"
                            placeholder="Describe el avance o hallazgo...">{{ old('descripcion_progreso', $evidencia->descripcion_progreso) }}</textarea>
                        @error('descripcion_progreso')
                            <span class="text-danger small">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="mt-3">
                        <a href="{{ route($rutaServicio . '.edit', $evidencia->servicio_id) }}"
                            class="btn btn-outline-secondary rounded-pill">Cancelar</a>
                        <button type="submit" class="btn btn-info text-white rounded-pill px-4">
                            <i class="bi bi-check2 mr-2"></i>Guardar cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
