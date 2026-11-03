<div class="btn-group" role="group">
    <a href="{{ route('admin.productos.show', $row->id) }}"
        class="btn btn-sm btn-outline-info border-0" title="Ver detalle">
        <i class="bi bi-eye"></i>
    </a>
    <a href="{{ route('admin.productos.edit', $row->id) }}"
        class="btn btn-sm btn-outline-warning border-0" title="Editar">
        <i class="bi bi-pencil-square"></i>
    </a>
    <button type="button" class="btn btn-sm btn-outline-danger border-0"
        data-delete-entity="productos" data-delete-id="{{ $row->id }}"
        data-delete-name="{{ $row->nombre }}" title="Eliminar">
        <i class="bi bi-trash"></i>
    </button>
</div>
