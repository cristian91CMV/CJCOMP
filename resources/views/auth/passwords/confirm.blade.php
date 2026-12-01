@extends('layouts.auth')

@section('contenido')

<h5 class="text-white text-center mb-3">
    Confirmar contraseña
</h5>

<form method="POST" action="{{ route('password.confirm.store') }}" data-aos="fade-up" data-disable-on-submit>
    @csrf

    <div class="form-group">
        <x-password-input class="@error('password') is-invalid @enderror" name="password" required
            autocomplete="current-password" />
        @error('password')<span class="text-danger small">{{ $message }}</span>@enderror
    </div>

    <button type="submit" class="btn btn-info btn-block">
        Confirmar
    </button>
</form>

@endsection
