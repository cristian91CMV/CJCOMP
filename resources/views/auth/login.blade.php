@extends('layouts.auth')

@section('contenido')
    <h4 class="text-center text-white font-weight-bold mb-3 mb-md-4" data-aos="fade-down">
        Iniciar Sesión
    </h4>

    <form method="POST" action="{{ route('login') }}" data-aos="fade-up">
        @csrf

        <div class="form-group">
            <label class="text-muted small">Correo</label>
            <input type="email" class="form-control @error('email') is-invalid @enderror" name="email"
                value="{{ old('email') }}" required autofocus>
            @error('email')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label class="text-muted small">Contraseña</label>
            <x-password-input class="@error('password') is-invalid @enderror" name="password" required
                autocomplete="current-password" />
            @error('password')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group form-check">
            <input type="checkbox" class="form-check-input" name="remember" id="remember">
            <label class="form-check-label text-muted small" for="remember">Recordarme</label>
        </div>

        <button type="submit" class="btn btn-info btn-block font-weight-bold">
            Acceder
        </button>

        <div class="text-center mt-3">
            <a href="{{ route('password.request') }}" class="small text-info">
                ¿Olvidaste tu contraseña?
            </a>
        </div>

        <div class="text-center mt-3 small text-muted">
            ¿No tienes cuenta? <a href="{{ route('register') }}" class="text-info">Regístrate aquí</a>
        </div>
    </form>
@endsection
