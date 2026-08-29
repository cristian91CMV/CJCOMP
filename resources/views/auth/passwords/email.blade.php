@extends('layouts.auth')


@section('contenido')

<h4 class="text-center text-white font-weight-bold mb-4">
    Recuperar contraseña
</h4>

<form method="POST" action="{{ route('password.email') }}" data-aos="fade-up">
    @csrf

    <div class="form-group">
        <label class="text-muted small">Correo</label>
        <input type="email" class="form-control" name="email" required>
    </div>

    <button class="btn btn-info btn-block">
        Enviar enlace
    </button>
</form>

@endsection
