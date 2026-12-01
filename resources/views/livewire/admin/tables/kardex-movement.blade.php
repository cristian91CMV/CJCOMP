@php
    $badge = match ($movement) {
        'entrada' => 'success',
        'salida' => 'danger',
        default => 'warning',
    };
@endphp

<span class="badge badge-{{ $badge }} badge-pill px-3">{{ ucfirst($movement) }}</span>
