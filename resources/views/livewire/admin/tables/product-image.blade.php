@php
    $imagePath = \Illuminate\Support\Facades\Schema::hasTable('producto_imagenes')
        ? $row->imagen
        : $row->getRawOriginal('imagen');
@endphp

@if ($imagePath)
    <img src="{{ asset('storage/' . $imagePath) }}" alt="{{ $row->nombre }}"
        class="rounded" style="width: 50px; height: 50px; object-fit: cover; cursor: pointer;"
        data-preview-image="{{ asset('storage/' . $imagePath) }}" data-preview-name="{{ $row->nombre }}"
        loading="lazy" decoding="async">
@else
    <img src="{{ asset('assets/img/misc/placeholder.svg') }}" alt="Sin imagen"
        class="rounded" style="width: 50px; height: 50px; object-fit: cover; opacity: 0.5;"
        loading="lazy" decoding="async">
@endif
