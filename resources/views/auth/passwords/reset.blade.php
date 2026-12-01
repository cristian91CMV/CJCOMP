@extends('layouts.auth')

@section('contenido')

<h4 class="text-center text-white font-weight-bold mb-4">
    Restablecer contraseña
</h4>

<form method="POST" action="{{ route('password.update') }}" data-aos="fade-up" data-disable-on-submit>
    @csrf

    <input type="hidden" name="token" value="{{ $token }}">

    <div class="form-group">
        <input type="email" class="form-control @error('email') is-invalid @enderror" name="email"
            value="{{ old('email', $email) }}" required autocomplete="email" placeholder="Correo">
        @error('email')<span class="invalid-feedback">{{ $message }}</span>@enderror
    </div>

    <div class="form-group">
        <x-password-input class="@error('password') is-invalid @enderror" name="password" required
            autocomplete="new-password" placeholder="Nueva contraseña" />
        @error('password')<span class="text-danger small">{{ $message }}</span>@enderror
    </div>

    <div class="form-group">
        <x-password-input name="password_confirmation" required autocomplete="new-password"
            placeholder="Confirmar contraseña" />
        @error('password_confirmation')<span class="text-danger small">{{ $message }}</span>@enderror
    </div>

    <button type="submit" class="btn btn-info btn-block">
        Restablecer
    </button>
</form>

@endsection
