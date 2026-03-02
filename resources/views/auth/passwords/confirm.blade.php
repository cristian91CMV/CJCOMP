@extends('layouts.auth')

@section('contenido')

<h5 class="text-white text-center mb-3">
    Confirmar contraseña
</h5>

<form method="POST" action="{{ route('password.confirm') }}" data-aos="fade-up">
    @csrf

    <div class="form-group">
        <input type="password" class="form-control" name="password" required>
    </div>

    <button class="btn btn-info btn-block">
        Confirmar
    </button>
</form>

@endsection
