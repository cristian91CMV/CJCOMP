@forelse ($row->comprobantes as $comprobante)
    <div class="mb-1">
        <span class="badge badge-{{ $comprobante->estado === 'aprobado' ? 'success' : ($comprobante->estado === 'rechazado' ? 'danger' : 'warning') }}">
            #{{ $comprobante->id_comprobante }} · {{ ucfirst($comprobante->estado) }}
        </span>
        <small class="d-block text-muted">{{ $comprobante->fecha_envio->format('d/m/Y H:i') }}</small>
        @if ($comprobante->motivo_rechazo)
            <small class="d-block text-danger">Motivo: {{ $comprobante->motivo_rechazo }}</small>
        @endif
    </div>
@empty
    <span class="text-muted">Sin comprobantes</span>
@endforelse

@if ($row->estado === 'anulada')
    @php
        $cancellationReason = match ($row->motivo_anulacion) {
            'solicitud_cliente' => 'Solicitud del cliente',
            'comprobante_invalido' => 'Comprobante de pago inválido',
            'sin_disponibilidad' => 'Producto sin disponibilidad',
            'reserva_vencida' => 'Reserva vencida',
            'error_registro' => 'Error en el registro de la venta',
            'otro' => 'Otro motivo',
            default => $row->motivo_anulacion ?: 'motivo no disponible',
        };
    @endphp
    <div class="alert alert-danger mt-2 mb-2">
        Venta anulada: {{ $cancellationReason }}
        @if ($row->observaciones_anulacion)
            <div>{{ $row->observaciones_anulacion }}</div>
        @endif
    </div>
@endif
@if ($row->devuelta_at)
    <div class="alert alert-info mt-2 mb-2">
        Venta devuelta {{ $row->devuelta_at->format('d/m/Y H:i') }}.
        @if ($row->observaciones_devolucion)
            <div>{{ $row->observaciones_devolucion }}</div>
        @endif
    </div>
@endif

@if (
    $row->estado === 'borrador'
    && $row->comprobantes->contains('estado', 'rechazado')
    && !$row->comprobantes->contains('estado', 'pendiente')
)
    <form action="{{ route('cliente.compras.comprobantes.store', $row) }}" method="POST"
        enctype="multipart/form-data" class="mt-2"
        data-swal-confirm="El administrador revisará este nuevo comprobante."
        data-swal-title="¿Enviar comprobante?">
        @csrf
        <div class="form-group mb-2">
            <label for="comprobante-{{ $row->id }}" class="small mb-1">Enviar otro comprobante</label>
            <input id="comprobante-{{ $row->id }}" type="file" name="comprobante"
                class="form-control-file" accept="image/jpeg,image/png,application/pdf" required>
        </div>
        <button type="submit" class="btn btn-sm btn-outline-info">Enviar</button>
    </form>
@endif

@if ($row->estado === 'confirmada' && $row->facturada_at)
    <a class="btn btn-sm btn-outline-info mt-1" href="{{ route('cliente.compras.factura.descargar', $row) }}">
        <i class="bi bi-file-earmark-pdf"></i> Descargar factura
    </a>
@endif
