@extends('layouts.auth')


@section('contenido')

<h4 class="text-center text-white font-weight-bold mb-4">
    Recuperar contraseña
</h4>

<form method="POST" action="{{ route('password.email') }}" data-aos="fade-up" data-disable-on-submit>
    @csrf

    @if (session('status'))
        <div class="alert alert-info" role="status">{{ session('status') }}</div>
    @endif
    @error('email')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    <div class="form-group">
        <label class="text-muted small">Correo</label>
        <input type="email" class="form-control @error('email') is-invalid @enderror" name="email"
            value="{{ old('email') }}" required autocomplete="email">
    </div>

    <button type="submit" class="btn btn-info btn-block">
        Enviar enlace
    </button>
</form>

@endsection
