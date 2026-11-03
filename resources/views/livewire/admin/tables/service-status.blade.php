@php
    $classes = [
        'pendiente' => 'secondary',
        'iniciado' => 'dark',
        'en_progreso' => 'warning',
        'completado' => 'success',
        'finalizado' => 'danger',
    ];
    $class = $classes[$row->estado] ?? 'secondary';
@endphp

<span class="badge badge-{{ $class }} badge-pill px-3 py-2 text-white font-weight-bold">
    {{ strtoupper(str_replace('_', ' ', $row->estado)) }}
</span>
