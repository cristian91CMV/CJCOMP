@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <section class="container mt-5 pb-5">
        <div class="card shadow border-0" data-aos="zoom-in">
            <div class="card-header font-weight-bold bg-info text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-calendar-plus"></i> Agendar nuevo servicio</span>
                    <a href="{{ route('public.servicios') }}" class="btn btn-outline-dark mt-2 btn-sm">
                        <i class="bi bi-arrow-left"></i> Volver
                    </a>
                </div>
            </div>

            <div class="card-body text-white" id="modalEditarPerfil">
                <form method="POST" action="{{ route('public.servicios.store') }}">
                    @csrf

                    <div class="form-group" data-aos="fade-up" data-aos-delay="100">
                        <label class="text-cyan">Nombre del equipo / servicio</label>
                        <input type="text" name="nombre_servicio" class="form-control" placeholder="Ej: Laptop Asus - Mantenimiento" required>
                    </div>

                    <div class="form-group" data-aos="fade-up" data-aos-delay="200">
                        <label class="text-cyan">Describe el problema</label>
                        <textarea name="descripcion" class="form-control" rows="4" placeholder="Detalla qué fallas presenta..."></textarea>
                    </div>

                    <div class="form-group" data-aos="fade-up" data-aos-delay="300">
                        <label class="text-cyan">Fecha que deseas traer el equipo</label>
                        <input type="date" name="fecha_agendada" class="form-control" required>
                    </div>

                    <div class="mt-4" data-aos="fade-up" data-aos-delay="400">
                        <button class="btn btn-info btn-block text-white font-weight-bold py-2 shadow">
                            CONFIRMAR AGENDAMIENTO
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
