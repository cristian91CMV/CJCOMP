@if ($row->cliente)
    <strong>{{ $row->cliente->nombre }} {{ $row->cliente->apellido_paterno }}
        {{ $row->cliente->apellido_materno }}</strong>
    <br>
    <small class="text-muted">{{ $row->cliente->user?->email ?? '' }}</small>
@else
    <span class="text-muted">Sin cliente</span>
@endif
