@php
    $isTechnician = auth()->user()->hasRole('tecnico');
    $isOwnSale = $row->historial->contains(
        fn ($history) => (int) $history->id_usuario === (int) auth()->id()
            && in_array($history->accion, ['venta_creada', 'venta_presencial_registrada'], true)
    );
    $salesRoute = $isTechnician ? 'tecnico.ventas' : 'admin.ventas';
    $proofRoute = $isTechnician ? 'tecnico.comprobantes' : 'admin.comprobantes';
@endphp
<div class="d-flex flex-wrap mb-2">
    <a class="btn btn-sm btn-outline-info mr-1 mb-1" href="{{ route($salesRoute.'.show', $row) }}">
        <i class="bi bi-eye mr-1"></i>Detalle
    </a>
    @unless ($isTechnician)
    @if ($row->estado === 'borrador')
        <a class="btn btn-sm btn-outline-secondary mr-1 mb-1" href="{{ route('admin.ventas.edit', $row) }}">
            <i class="bi bi-pencil-square mr-1"></i>Editar
        </a>
    @endif
    @if (in_array($row->estado, ['borrador', 'confirmada'], true) && !$row->entregada_at)
        <button class="btn btn-sm btn-outline-danger mr-1 mb-1" type="button"
            data-toggle="modal" data-target="#anular-venta-{{ $row->id }}">
            <i class="bi bi-x-circle mr-1"></i>
            Anular
        </button>
    @endif
    @endunless
</div>

@foreach ($row->comprobantes as $comprobante)
    <div class="border rounded p-2 mb-2 bg-light">
        <div class="d-flex align-items-center justify-content-between flex-wrap mb-1">
            <a href="{{ route($proofRoute.'.imagen', $comprobante) }}" target="_blank" rel="noopener">
                <i class="bi bi-paperclip mr-1"></i>Comprobante #{{ $comprobante->id_comprobante }}
            </a>
            <span class="badge badge-{{ $comprobante->estado === 'aprobado' ? 'success' : ($comprobante->estado === 'rechazado' ? 'danger' : 'warning') }}">
                {{ ucfirst($comprobante->estado) }}
            </span>
            <small class="d-block text-secondary">{{ $comprobante->fecha_envio->format('d/m/Y H:i') }}</small>
        </div>
        @if ($comprobante->estado === 'pendiente' && $row->estado === 'borrador' && (!$isTechnician || !$isOwnSale))
            <form action="{{ route($proofRoute.'.aprobar', $comprobante) }}" method="POST" class="d-inline"
                data-swal-confirm="Se confirmará la venta y se notificará al cliente para que genere su factura."
                data-swal-title="¿Aprobar compra?"
                data-swal-button="Aprobar compra">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-sm btn-success mb-1">
                    <i class="bi bi-check2-circle mr-1"></i>
                    Aprobar
                </button>
            </form>
            <form action="{{ route($proofRoute.'.rechazar', $comprobante) }}" method="POST" class="d-inline"
                data-swal-confirm="El cliente recibirá una notificación y podrá enviar otro comprobante."
                data-swal-title="¿Rechazar comprobante?"
                data-swal-button="Rechazar"
                data-swal-icon="warning">
                @csrf
                @method('PATCH')
                <label class="sr-only" for="motivo-rechazo-{{ $comprobante->id_comprobante }}">Motivo del rechazo</label>
                <input id="motivo-rechazo-{{ $comprobante->id_comprobante }}" type="text" name="motivo_rechazo"
                    class="form-control form-control-sm mb-1" placeholder="Motivo obligatorio del rechazo"
                    maxlength="2000" required>
                <button type="submit" class="btn btn-sm btn-outline-danger mb-1">
                    <i class="bi bi-x-circle mr-1"></i>
                    Rechazar
                </button>
            </form>
        @endif
    </div>
@endforeach

@if (!$isTechnician && in_array($row->estado, ['borrador', 'confirmada'], true) && !$row->entregada_at)
    <div class="modal fade" id="anular-venta-{{ $row->id }}" tabindex="-1" role="dialog"
        aria-labelledby="anular-venta-title-{{ $row->id }}" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form action="{{ route('admin.ventas.anular', $row) }}" method="POST" class="modal-content"
                data-swal-confirm="Esta acción anulará la venta #{{ $row->id }}. Revisa el motivo antes de confirmar."
                data-swal-title="Confirmar anulación" data-swal-button="Anular venta" data-swal-icon="warning">
                @csrf
                @method('PATCH')
                <div class="modal-header">
                    <h5 class="modal-title text-danger font-weight-bold" id="anular-venta-title-{{ $row->id }}">
                        <i class="bi bi-exclamation-triangle mr-2"></i>Anular venta #{{ $row->id }}
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <strong>Esta acción no se puede deshacer desde esta pantalla.</strong>
                        <div class="mt-1">{{ $row->cliente?->user?->name ?? 'Cliente sin vínculo' }}</div>
                        <div>Total: {{ number_format((float) $row->total, 2) }} Bs</div>
                    </div>
                    <label for="reason-{{ $row->id }}" class="font-weight-bold">Motivo de anulación</label>
                    <select id="reason-{{ $row->id }}" name="motivo_anulacion" class="form-control mb-2" required>
                        <option value="">Selecciona un motivo</option>
                        <option value="solicitud_cliente">Solicitud del cliente</option>
                        <option value="comprobante_invalido">Comprobante de pago inválido</option>
                        <option value="sin_disponibilidad">Producto sin disponibilidad</option>
                        <option value="reserva_vencida">Reserva vencida</option>
                        <option value="error_registro">Error en el registro de la venta</option>
                        <option value="otro">Otro motivo</option>
                    </select>
                    <label for="note-{{ $row->id }}" class="font-weight-bold">Observaciones</label>
                    <textarea id="note-{{ $row->id }}" name="observaciones_anulacion" class="form-control" rows="3" maxlength="5000"></textarea>
                    @if ($row->estado === 'confirmada')
                        <small class="form-text text-warning">Solo se revertirá el inventario si la venta aún no se entregó.</small>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger">Confirmar anulación</button>
                </div>
            </form>
        </div>
    </div>
@endif
