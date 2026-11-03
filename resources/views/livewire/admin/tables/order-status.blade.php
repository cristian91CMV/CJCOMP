@php
    $classes = [
        'pendiente' => 'warning',
        'confirmado' => 'info',
        'procesando' => 'info',
        'enviado' => 'primary',
        'entregado' => 'success',
        'completado' => 'success',
        'cancelado' => 'danger',
        'rechazado' => 'danger',
    ];
@endphp

<span class="badge badge-{{ $classes[$row->estado] ?? 'secondary' }} text-capitalize">
    {{ str_replace('_', ' ', $row->estado) }}
</span>
