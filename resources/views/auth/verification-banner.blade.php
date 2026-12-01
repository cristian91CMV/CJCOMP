@if (auth()->check() && ! auth()->user()->hasVerifiedEmail())
    <div class="alert alert-warning mx-3 mx-md-4 mt-3 mb-0" role="status">
        Tu correo todavía no está verificado.
        <a href="{{ route('verification.notice') }}" class="alert-link">Revisar o reenviar el enlace</a>.
        Puedes seguir usando tu cuenta mientras confirmas la dirección.
    </div>
@endif
