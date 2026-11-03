@php
    $classes = [
        'pendiente' => 'warning',
        'iniciado' => 'info',
        'en_progreso' => 'primary',
        'finalizado' => 'success',
        'completado' => 'success',
        'cancelado' => 'danger',
        'rechazado' => 'danger',
    ];
@endphp

<span class="badge badge-{{ $classes[$row->estado] ?? 'secondary' }} text-capitalize">
    {{ str_replace('_', ' ', $row->estado) }}
</span>
