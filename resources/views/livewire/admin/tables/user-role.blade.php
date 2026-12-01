@php
    $selectedRole = $row->roles->first()?->name;
    $backgroundColor = match ($selectedRole) {
        'admin' => '#17a2b8',
        'tecnico' => '#6f42c1',
        'cliente' => '#28a745',
        default => '#6c757d',
    };
@endphp

<select class="role-select badge-select" data-user-id="{{ $row->id }}"
    data-url="{{ route('admin.usuarios.changeRole', $row) }}"
    style="border: none; border-radius: 50px; padding: 6px 30px 6px 18px; font-weight: bold; font-size: 0.85rem; color: #fff; cursor: pointer; appearance: none; background-color: {{ $backgroundColor }}; background-image: url('data:image/svg+xml;utf8,<svg fill=\'white\' xmlns=\'http://www.w3.org/2000/svg\' width=\'12\' height=\'12\' viewBox=\'0 0 16 16\'><path d=\'M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z\'/></svg>'); background-repeat: no-repeat; background-position: right 10px center; outline: none;">
    @foreach ($roles as $value => $label)
        <option value="{{ $value }}" @selected($selectedRole === $value)>{{ $label }}</option>
    @endforeach
</select>
