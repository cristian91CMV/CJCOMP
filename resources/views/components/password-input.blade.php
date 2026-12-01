@php($inputId = $attributes->get('id'))
<div class="input-group password-input-group">
    <input {{ $attributes->merge(['type' => 'password', 'class' => 'form-control']) }}>
    <div class="input-group-append">
        <button
            class="btn btn-outline-secondary password-toggle"
            type="button"
            data-password-toggle
            aria-label="Mostrar contraseña"
            aria-pressed="false"
            title="Mostrar contraseña"
            @if ($inputId) aria-controls="{{ $inputId }}" @endif
        >
            <svg data-password-icon="show" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z" />
                <circle cx="12" cy="12" r="3" />
            </svg>
            <svg data-password-icon="hide" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" hidden>
                <path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8" />
                <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a15.8 15.8 0 0 1-3.2 4.1M6.2 6.2C3.5 8.1 2 12 2 12s3.6 7 10 7c1.2 0 2.3-.2 3.3-.6" />
            </svg>
        </button>
    </div>
</div>
