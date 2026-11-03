@if ($row->stock_disponible > $row->stock_seguridad)
    <span class="badge badge-success badge-pill px-3">{{ $row->stock_disponible }}</span>
@elseif ($row->stock_disponible > 0)
    <span class="badge badge-warning badge-pill px-3">{{ $row->stock_disponible }}</span>
@else
    <span class="badge badge-danger badge-pill px-3">AGOTADO</span>
@endif
