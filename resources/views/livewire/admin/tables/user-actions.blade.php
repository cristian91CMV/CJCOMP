<div class="btn-group" role="group">
    <a href="{{ route('admin.usuarios.show', $row) }}"
        class="btn btn-sm btn-outline-info border-0" title="Ver detalle">
        <i class="bi bi-eye"></i>
    </a>
    <a href="{{ route('admin.usuarios.edit', $row) }}"
        class="btn btn-sm btn-outline-warning border-0" title="Editar">
        <i class="bi bi-pencil-square"></i>
    </a>
    @if ($row->id !== auth()->id())
        <button type="button" class="btn btn-sm btn-outline-danger border-0"
            data-delete-entity="usuarios" data-delete-id="{{ $row->id }}"
            data-delete-name="{{ $row->name }}" title="Eliminar">
            <i class="bi bi-trash"></i>
        </button>
    @endif
</div>
