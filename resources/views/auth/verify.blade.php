@extends('layouts.auth')
@section('contenido')

<h5 class="text-white text-center mb-3">
    Verifica tu correo
</h5>

<p class="text-muted text-center small">
    Revisa tu correo para continuar.
</p>

<form method="POST" action="{{ route('verification.resend') }}" data-aos="fade-up">
    @csrf
    <button class="btn btn-info btn-block">
        Reenviar verificación
    </button>
</form>

@endsection
