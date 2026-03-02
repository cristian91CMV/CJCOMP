@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <div class="hero-custom">
        <div class="shape-blob" style="top: -100px; left: -100px;"></div>
        <div class="container text-center">
            <div class="row justify-content-center">
                <div class="col-lg-10 hero-content" data-aos="fade-down">
                    <h1 class="hero-title">GESTIÓN DE <span class="text-cyan">USUARIOS</span></h1>
                    <p class="lead opacity-75 mt-4 text-white">Control y administración de usuarios del sistema.</p>
                </div>
            </div>
        </div>
    </div>

    <section class="container mt-n5 pb-5">
        <div class="row">
            <div class="col-12" data-aos="fade-up">

                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                        <i class="bi bi-check-circle-fill mr-2"></i>{{ session('success') }}
                        <button type="button" class="close" data-dismiss="alert">
                            <span>&times;</span>
                        </button>
                    </div>
                @endif

                <div class="card shadow-lg border-0" style="border-radius: 20px; overflow: hidden;">
                    <div class="card-header bg-white py-4">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <h4 class="mb-0 font-weight-bold text-dark">
                                <i class="bi bi-people text-info mr-2"></i>
                                Listado de Usuarios
                            </h4>
                            <span class="d-none d-md-inline mx-3">—</span>
                            <a href="{{ route('admin.usuarios.create') }}"
                                class="btn btn-info text-white rounded-pill px-4 shadow-sm font-weight-bold">
                                <i class="bi bi-plus-circle-fill mr-2"></i> NUEVO USUARIO
                            </a>
                        </div>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive p-4">
                            <table id="tablaUsuarios" class="table table-hover mb-0" style="width:100%">
                                <thead class="thead-dark">
                                    <tr>
                                        <th class="px-3">ID</th>
                                        <th>Nombre</th>
                                        <th>Correo</th>
                                        <th>Rol</th>
                                        <th>Creado</th>
                                        <th class="text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody style="background-color: #e0f2fe;">
                                    @forelse ($usuarios as $usuario)
                                        <tr style="background-color: #e0f2fe;">
                                            <td class="px-3 align-middle text-dark font-weight-bold">{{ $usuario->id }}
                                            </td>
                                            <td class="align-middle">
                                                <strong class="text-dark">{{ $usuario->name }}</strong>
                                            </td>
                                            <td class="align-middle text-dark">
                                                {{ $usuario->email }}
                                            </td>
                                            <td class="align-middle">
                                                <select class="role-select badge-select" data-user-id="{{ $usuario->id }}"
                                                    data-url="{{ route('admin.usuarios.changeRole', $usuario) }}"
                                                    style="
                                                        border: none;
                                                        border-radius: 50px;
                                                        padding: 6px 18px;
                                                        font-weight: bold;
                                                        font-size: 0.85rem;
                                                        color: #fff;
                                                        cursor: pointer;
                                                        appearance: none;
                                                        -webkit-appearance: none;
                                                        -moz-appearance: none;
                                                        background-color: {{ $usuario->roles->first()?->name === 'admin' ? '#17a2b8' : ($usuario->roles->first()?->name === 'cliente' ? '#28a745' : '#6c757d') }};
                                                        background-image: url('data:image/svg+xml;utf8,<svg fill=\'white\' xmlns=\'http://www.w3.org/2000/svg\' width=\'12\' height=\'12\' viewBox=\'0 0 16 16\'><path d=\'M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z\'/></svg>');
                                                        background-repeat: no-repeat;
                                                        background-position: right 10px center;
                                                        padding-right: 30px;
                                                        outline: none;
                                                    ">
                                                    @foreach ($roles as $rol)
                                                        <option value="{{ $rol->name }}"
                                                            {{ $usuario->roles->contains('name', $rol->name) ? 'selected' : '' }}>
                                                            {{ ucfirst($rol->name) }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td class="align-middle small text-dark">
                                                {{ $usuario->created_at->format('d/m/Y') }}
                                            </td>
                                            <td class="text-center align-middle">
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('admin.usuarios.show', $usuario) }}"
                                                        class="btn btn-sm btn-outline-info border-0" title="Ver detalle">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a href="{{ route('admin.usuarios.edit', $usuario) }}"
                                                        class="btn btn-sm btn-outline-warning border-0" title="Editar">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </a>
                                                    @if ($usuario->id !== auth()->id())
                                                        <button type="button"
                                                            class="btn btn-sm btn-outline-danger border-0"
                                                            onclick="confirmarEliminacion('usuarios', {{ $usuario->id }}, '{{ $usuario->name }}')"
                                                            title="Eliminar">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        {{-- El estado vacío es manejado automáticamente por DataTables --}}
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Formulario oculto para eliminar -->
    <form id="formEliminar" method="POST" style="display: none;">
        @csrf
        @method('DELETE')
    </form>
@endsection

@section('js')
    <script src="{{ asset('assets/js/usuarios/usuarios.js') }}"></script>
    <script>
        const roleColors = {
            'admin': '#17a2b8',
            'cliente': '#28a745',
        };
        const defaultColor = '#6c757d';

        document.querySelectorAll('.role-select').forEach(function(select) {
            select.addEventListener('change', function() {
                const url = this.dataset.url;
                const rol = this.value;
                const selectEl = this;

                // Cambiar color inmediatamente
                selectEl.style.backgroundColor = roleColors[rol] || defaultColor;

                fetch(url, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                                .getAttribute('content'),
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            rol: rol
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: '¡Rol actualizado!',
                                text: data.message,
                                showConfirmButton: false,
                                timer: 1500,
                                timerProgressBar: true,
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.error || 'No se pudo cambiar el rol'
                            });
                            location.reload();
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Error de conexión'
                        });
                        location.reload();
                    });
            });

            // Estilo de las opciones (para navegadores que lo soporten)
            select.querySelectorAll('option').forEach(opt => {
                opt.style.backgroundColor = '#fff';
                opt.style.color = '#333';
            });
        });
    </script>
@endsection
