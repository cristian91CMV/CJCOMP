@extends('layouts.auth')

@section('contenido')

<h4 class="text-center text-white font-weight-bold mb-4">
    Restablecer contraseña
</h4>

<form method="POST" action="{{ route('password.update') }}" data-aos="fade-up">
    @csrf

    <input type="hidden" name="token" value="{{ $token }}">

    <div class="form-group">
        <input type="email" class="form-control" name="email" required placeholder="Correo">
    </div>

    <div class="form-group">
        <input type="password" class="form-control" name="password" required placeholder="Nueva contraseña">
    </div>

    <div class="form-group">
        <input type="password" class="form-control" name="password_confirmation" required placeholder="Confirmar contraseña">
    </div>

    <button class="btn btn-info btn-block">
        Restablecer
    </button>
</form>

@endsection
