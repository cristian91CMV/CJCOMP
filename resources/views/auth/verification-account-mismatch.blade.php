@extends('layouts.auth')

@section('contenido')
    <section class="container py-5" role="alert">
        <div class="card mx-auto shadow-sm border-0" style="max-width: 560px; border-radius: 16px;">
            <div class="card-body p-4 p-md-5 text-center">
                <div class="text-info mb-3" aria-hidden="true" style="font-size: 2rem;">✉</div>
                <h1 class="h4 mb-3">El enlace corresponde a otra cuenta</h1>
                <p class="text-muted mb-0">
                    Para verificar el correo, inicia sesión con la cuenta que recibió este mensaje y vuelve a abrir el enlace.
                    Si cambiaste la dirección de correo, solicita un enlace nuevo desde tu perfil.
                </p>
                <p class="text-muted mt-3 mb-2">Sigue estos pasos para corregirlo:</p>
                <ol class="text-left text-muted pl-4 mb-4">
                    <li>Pulsa <strong>Cerrar sesión y cambiar de cuenta</strong>. Esto cierra tu sesión en CJCOMP, no la de Gmail.</li>
                    <li>En CJCOMP, inicia sesión con la cuenta cuyo correo recibió el mensaje.</li>
                    <li>Abre <strong>Verificar correo</strong>, pulsa <strong>Reenviar verificación</strong> y usa el mensaje más reciente.</li>
                </ol>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-info" type="submit">Cerrar sesión y cambiar de cuenta</button>
                </form>
            </div>
        </div>
    </section>
@endsection
