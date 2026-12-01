@if ($row->cliente)
    <strong>{{ $row->cliente->nombre }} {{ $row->cliente->apellido_paterno }}
        {{ $row->cliente->apellido_materno }}</strong>
    <br>
    @unless (auth()->user()->hasRole('tecnico'))
        <small class="text-muted">{{ $row->cliente->user?->email ?? '' }}</small>
    @endunless
@else
    <span class="text-muted">Sin cliente</span>
@endif
