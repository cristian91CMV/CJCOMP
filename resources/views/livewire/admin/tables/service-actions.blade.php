@php
    $esTecnico = auth()->user()->hasRole('tecnico');
    $rutaServicio = $esTecnico ? 'tecnico.servicios' : 'admin.servicios';
    $puedeAbrirServicio = ! $esTecnico || (int) $row->tecnico_id === (int) auth()->id();
@endphp
<div class="btn-group" role="group">
    @if ($puedeAbrirServicio)
        <a href="{{ route($rutaServicio . '.show', $row) }}"
            class="btn btn-sm btn-outline-info border-0" title="Ver detalle">
            <i class="bi bi-eye"></i>
        </a>
        @if ($esTecnico && $row->estado === 'finalizado')
            <a href="{{ route('tecnico.servicios.pdf', $row) }}" target="_blank" rel="noopener"
                class="btn btn-sm btn-outline-danger border-0" title="Generar PDF">
                <i class="bi bi-file-pdf"></i>
            </a>
        @elseif ($esTecnico || $row->estado !== 'finalizado')
            <a href="{{ route($rutaServicio . '.edit', $row) }}"
                class="btn btn-sm btn-outline-warning border-0" title="Editar">
                <i class="bi bi-pencil-square"></i>
            </a>
        @else
            <button type="button" class="btn btn-sm btn-outline-danger border-0"
                data-generate-pdf="servicios" data-generate-id="{{ $row->id }}" title="Generar PDF">
                <i class="bi bi-file-pdf"></i>
            </button>
        @endif
        @unless ($esTecnico)
            <button type="button" class="btn btn-sm btn-outline-danger border-0"
                data-delete-entity="servicios" data-delete-id="{{ $row->id }}"
                data-delete-name="{{ $row->nombre_servicio }}" title="Eliminar">
                <i class="bi bi-trash"></i>
            </button>
        @endunless
    @else
        <span class="text-muted px-2" title="Servicio visible en el listado global">
            <i class="bi bi-lock"></i>
        </span>
    @endif
</div>
