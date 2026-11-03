<div class="btn-group" role="group">
    <a href="{{ route('admin.servicios.show', $row) }}"
        class="btn btn-sm btn-outline-info border-0" title="Ver detalle">
        <i class="bi bi-eye"></i>
    </a>
    @if ($row->estado !== 'finalizado')
        <a href="{{ route('admin.servicios.edit', $row) }}"
            class="btn btn-sm btn-outline-warning border-0" title="Editar">
            <i class="bi bi-pencil-square"></i>
        </a>
    @else
        <button type="button" class="btn btn-sm btn-outline-danger border-0"
            data-generate-pdf="servicios" data-generate-id="{{ $row->id }}" title="Generar PDF">
            <i class="bi bi-file-pdf"></i>
        </button>
    @endif
    <button type="button" class="btn btn-sm btn-outline-danger border-0"
        data-delete-entity="servicios" data-delete-id="{{ $row->id }}"
        data-delete-name="{{ $row->nombre_servicio }}" title="Eliminar">
        <i class="bi bi-trash"></i>
    </button>
</div>
