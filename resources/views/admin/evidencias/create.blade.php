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
                <h5 class="mb-0"><i class="bi bi-image text-info mr-2"></i>Agregar evidencia - Servicio #{{ $servicio->id }}
                </h5>
                <a href="{{ route($rutaServicio . '.show', $servicio) }}"
                    class="btn btn-outline-secondary btn-sm rounded-pill"><i class="bi bi-arrow-left mr-1"></i>Volver al
                    servicio</a>
            </div>
            <div class="card-body p-4">
                <form id="formAgregarEvidencia" enctype="multipart/form-data"
                    data-store-url="{{ route($rutaEvidencias . '.store', $servicio) }}">
                    @csrf
                    <input type="hidden" id="servicioId" name="servicio_id" value="{{ $servicio->id }}">
                    <div class="form-group">
                        <label class="font-weight-bold text-white">
                            <i class="bi bi-image text-info mr-1"></i>Seleccionar Imagen
                            <span class="text-danger">*</span>
                        </label>
                        <input type="file" name="imagen" id="inputEvidencia" class="form-control-file" accept="image/*"
                            required>
                        <small class="form-text text-muted">Formatos: JPG, JPEG, PNG. Máx 2MB</small>
                    </div>
                    <div class="form-group">
                        <div class="text-center" id="previewEvidencia" style="display: none;">
                            <img id="imgPreviewEvidencia" src="" class="img-fluid rounded shadow"
                                style="max-height: 200px;">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold text-white">
                            <i class="bi bi-chat-text text-info mr-1"></i>Descripción del Progreso
                        </label>
                        <textarea name="descripcion_progreso" class="form-control" rows="3"
                            placeholder="Describe el avance o hallazgo mostrado en esta evidencia..."></textarea>
                    </div>
                </form>
                <div class="mt-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill"
                        onclick="window.location='{{ route($rutaServicio . '.show', $servicio) }}'">Cancelar</button>
                    <button type="button" class="btn btn-info text-white rounded-pill px-4" onclick="guardarEvidencia()">
                        <i class="bi bi-save mr-2"></i>Guardar Evidencia
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection
