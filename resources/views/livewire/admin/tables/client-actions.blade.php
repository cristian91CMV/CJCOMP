<div class="btn-group" role="group">
    <a href="{{ route('admin.clientes.show', $row) }}"
        class="btn btn-sm btn-outline-info border-0" title="Ver detalle">
        <i class="bi bi-eye"></i>
    </a>
    <a href="{{ route('admin.clientes.edit', $row) }}"
        class="btn btn-sm btn-outline-warning border-0" title="Editar">
        <i class="bi bi-pencil-square"></i>
    </a>
    <button type="button" class="btn btn-sm btn-outline-danger border-0"
        data-delete-entity="clientes" data-delete-id="{{ $row->id }}"
        data-delete-name="{{ $row->cliente?->nombre ?? $row->name }}" title="Eliminar">
        <i class="bi bi-trash"></i>
    </button>
</div>
