@php
    $badge = match ($status) {
        'confirmada' => 'success',
        'anulada', 'rechazada' => 'danger',
        'devuelta' => 'info',
        'completada' => 'success',
        'pendiente_aprobacion', 'en_revision' => 'warning',
        default => 'secondary',
    };
    $label = match ($status) {
        'pendiente_aprobacion' => 'Pendiente de aprobación',
        'en_revision' => 'En revisión',
        'completada' => 'Completada',
        'rechazada' => 'Rechazada',
        'anulada' => 'Anulada',
        'devuelta' => 'Devuelta',
        default => ucfirst($status),
    };
@endphp

<span class="badge badge-{{ $badge }} badge-pill px-3 py-2">{{ $label }}</span>
