<header id="header" class="header sticky-top w-100">
    <nav class="navbar navbar-expand-md navbar-dark">
        <div class="container-fluid">

            @php
                $urlInicio = route('landing');

                if (auth()->check()) {
                    if (auth()->user()->hasRole('admin')) {
                        $urlInicio = route('admin.dashboard');
                    } elseif (auth()->user()->hasRole('tecnico')) {
                        $urlInicio = route('admin.dashboard');
                    } elseif (auth()->user()->hasRole('cliente')) {
                        $urlInicio = route('cliente.inicio');
                    }
                }
            @endphp

            <!-- LOGO DE LA PÁGINA: NO CAMBIA -->
            <a href="{{ $urlInicio }}" class="navbar-brand d-flex align-items-center flex-shrink-0">
                <div class="bg-info rounded-circle d-flex align-items-center justify-content-center"
                    style="width:35px; height:35px; min-width: 35px;">
                    <img src="{{ asset('assets/img/misc/cjcomp-mark.webp') }}" alt="CJ COMP"
                        class="img-fluid rounded-circle">
                </div>
                <span class="ml-2 font-weight-bold text-white d-sm-none d-md-inline">CJ COMP</span>
            </a>

            <button class="navbar-toggler border-0" type="button" data-toggle="collapse" data-target="#navbarMain"
                aria-controls="navbarMain" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarMain">

                @auth
                    <div class="ml-auto d-none d-md-flex align-items-center">
                        <img id="header-avatar" src="{{ auth()->user()->avatar_url }}" alt="Avatar"
                            class="rounded-circle border border-info shadow-sm"
                            style="width:35px;height:35px;object-fit:cover;margin-right:15px;">
                    </div>

                    <div class="d-none d-md-flex align-items-center text-white">
                        <div class="px-2 px-md-3 border-left border-secondary text-center">
                            <div style="font-size: 0.70rem; text-transform: uppercase;">
                                Bienvenido
                                <div class="mt-1">
                                    @if (auth()->user()->hasRole('cliente'))
                                        <strong>{{ auth()->user()->username ?? auth()->user()->name }}</strong>
                                    @else
                                        @if (auth()->user()->hasRole('admin') || auth()->user()->hasRole('tecnico'))
                                            <strong>{{ auth()->user()->name }}</strong>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endauth

                <ul class="navbar-nav ml-auto text-uppercase font-weight-bold">

                    <li class="nav-item">
                        @guest
                            <a class="nav-link py-2 py-md-1" href="{{ route('landing') }}"> <i class="bi bi-house-door"></i>
                                <span class="d-md-inline"> Inicio</span></a>
                        @else
                            <a class="nav-link py-2 py-md-1" href="{{ $urlInicio }}"> <i class="bi bi-house-door"></i>
                                <span class="d-md-inline"> Inicio</span></a>
                        @endguest
                    </li>

                    <li class="nav-item">
                        @auth
                            @if (auth()->user()->hasRole('admin'))
                                <a class="nav-link py-2 py-md-1" href="{{ route('admin.servicios.index') }}"><i
                                        class="bi bi-tools"></i>
                                    <span class="d-md-inline"> Servicios</span></a>
                            @elseif (auth()->user()->hasRole('tecnico'))
                                <a class="nav-link py-2 py-md-1" href="{{ route('tecnico.servicios.index') }}"><i
                                        class="bi bi-tools"></i>
                                    <span class="d-md-inline"> Servicios asignados</span></a>
                            @else
                                <a class="nav-link py-2 py-md-1" href="{{ route('public.servicios') }}"><i
                                        class="bi bi-tools"></i>
                                    <span class="d-md-inline"> Servicios</span></a>
                            @endif
                        @else
                            <a class="nav-link py-2 py-md-1" href="{{ route('public.servicios') }}"><i
                                    class="bi bi-tools"></i>
                                <span class="d-md-inline"> Servicios</span></a>
                        @endauth
                    </li>

                    @hasrole('admin')
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle py-2 py-md-1" href="#" data-toggle="dropdown"
                                role="button" aria-haspopup="true" aria-expanded="false">
                                <i class="bi bi-box-seam"></i>
                                <span class="d-md-inline"> Productos</span>
                            </a>
                            <div class="dropdown-menu shadow">
                                <a class="dropdown-item" href="{{ route('admin.productos.catalogo') }}">
                                    <i class="bi bi-grid"></i> Catálogo
                                </a>
                                <a class="dropdown-item" href="{{ route('admin.productos.index') }}">
                                    <i class="bi bi-list-ul"></i> Lista de productos
                                </a>
                            </div>
                        </li>
                    @else
                        @if (auth()->check() && auth()->user()->hasRole('tecnico'))
                            <li class="nav-item">
                                <a class="nav-link py-2 py-md-1" href="{{ route('tecnico.productos.index') }}">
                                    <i class="bi bi-box-seam"></i>
                                    <span class="d-md-inline"> Productos</span>
                                </a>
                            </li>
                        @elseif (auth()->guest() || auth()->user()->hasRole('cliente'))
                            <li class="nav-item">
                                <a class="nav-link py-2 py-md-1" href="{{ route('public.productos') }}">
                                    <i class="bi bi-box-seam"></i>
                                    <span class="d-md-inline"> Productos</span>
                                </a>
                            </li>
                        @endif
                    @endhasrole
                    @hasrole('tecnico')
                        <li class="nav-item">
                            <a class="nav-link py-2 py-md-1" href="{{ route('tecnico.ventas.index') }}">
                                <i class="bi bi-cart-check"></i>
                                <span class="d-md-inline"> Ventas</span>
                            </a>
                        </li>
                    @endhasrole
                    @hasrole('admin')
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle py-2 py-md-1" href="#" data-toggle="dropdown"
                                role="button" aria-haspopup="true" aria-expanded="false">
                                <i class="bi bi-receipt"></i>
                                <span class="d-md-inline"> Comercial</span>
                            </a>
                            <div class="dropdown-menu shadow">
                                <a class="dropdown-item" href="{{ route('admin.compras.index') }}">
                                    <i class="bi bi-truck"></i> Compras de proveedores
                                </a>
                                <a class="dropdown-item" href="{{ route('admin.ventas.index') }}">
                                    <i class="bi bi-cart-check"></i> Ventas
                                </a>
                                <a class="dropdown-item" href="{{ route('admin.reservas.whatsapp.index') }}">
                                    <i class="bi bi-whatsapp"></i> Reservas por WhatsApp
                                </a>
                                <a class="dropdown-item" href="{{ route('admin.kardex.index') }}">
                                    <i class="bi bi-journal-text"></i> Kardex
                                </a>
                            </div>
                        </li>
                    @endhasrole

                    @hasrole('cliente')
                        <li class="nav-item">
                            <a class="nav-link py-2 py-md-1" href="{{ route('cliente.reservas.index') }}">
                                <i class="bi bi-whatsapp"></i>
                                <span class="d-md-inline"> Mis reservas</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link py-2 py-md-1" href="{{ route('cliente.compras.index') }}">
                                <i class="bi bi-bag-check"></i>
                                <span class="d-md-inline"> Mis compras</span>
                            </a>
                        </li>
                    @endhasrole

                    @hasrole('admin')
                        <li class="nav-item">
                            <a class="nav-link py-2 py-md-1" href="{{ route('admin.analitycs') }}"> <i
                                    class="bi bi-graph-up"></i>
                                <span class="d-md-inline"> Analítica</span></a>
                        </li>
                    @endhasrole

                    @hasrole('admin')
                        <li class="nav-item">
                            <a class="nav-link py-2 py-md-1" href="{{ route('admin.clientes.index') }}"> <i
                                    class="bi bi-people"></i>
                                <span class="d-md-inline"> Clientes</span></a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link py-2 py-md-1" href="{{ route('admin.usuarios.index') }}"> <i
                                    class="bi bi-person-circle"></i> <span class="d-md-inline"> Usuarios</span></a>
                        </li>
                    @endhasrole

                    @auth
                        <li class="nav-item dropdown ml-md-2">
                            <a class="nav-link dropdown-toggle py-2 py-md-1" href="#" data-toggle="dropdown"
                                role="button" aria-haspopup="true" aria-expanded="false">
                                <i class="bi bi-gear"></i>
                            </a>
                            <div class="dropdown-menu dropdown-menu-right shadow">
                                <a class="dropdown-item" href="#" data-toggle="modal"
                                    data-target="#modalEditarPerfil"> <i class="bi bi-pencil-square"></i>
                                    Editar perfil
                                </a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="{{ route('logout') }}"
                                    onclick="event.preventDefault();document.getElementById('logout-form').submit();">
                                    <i class="bi bi-box-arrow-right"></i> Cerrar sesión
                                </a>
                                <form id="logout-form" method="POST" action="{{ route('logout') }}" class="d-none">
                                    @csrf
                                </form>
                            </div>
                        </li>
                    @else
                        <li class="nav-item">
                            <a id="ingresar" class="nav-link py-2 py-md-1"
                                href="{{ route('login', ['redirect' => request()->getRequestUri()]) }}">
                                <i class="bi bi-person-circle"></i> <span class="d-md-inline">Ingresar</span>
                            </a>
                        </li>
                    @endauth
                    @if (auth()->check())
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle py-2 py-md-1 position-relative" href="#"
                                data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                                <i class="bi bi-bell"></i>
                                @if (auth()->user()->unreadNotifications->count() > 0)
                                    <span id="header-notif-count" class="badge badge-danger badge-pill"
                                        style="position: absolute; top: -5px; right: -8px; font-size: 0.6rem;">
                                        {{ auth()->user()->unreadNotifications->count() }}
                                    </span>
                                @endif
                            </a>
                            <div id="notif-dropdown-menu" class="dropdown-menu dropdown-menu-right shadow"
                                style="min-width: 250px; max-height: 300px; overflow-y: auto;">
                                <h6 class="dropdown-header">Notificaciones</h6>
                                @forelse(auth()->user()->unreadNotifications as $notification)
                                    <a class="dropdown-item d-flex align-items-center small"
                                        href="{{ route('notification.read', $notification->id) }}">
                                        <div>
                                            <div class="text-gray-500" style="font-size: 0.75rem;">
                                                {{ $notification->created_at->diffForHumans() }}</div>
                                            <span class="font-weight-bold">{{ $notification->data['mensaje'] }}</span>
                                        </div>
                                    </a>
                                @empty
                                    <a class="dropdown-item text-center text-gray-500 small" href="#">No tienes
                                        notificaciones nuevas</a>
                                @endforelse

                                @if (auth()->user()->unreadNotifications->count() > 0)
                                    <div class="dropdown-divider"></div>
                                    <a class="dropdown-item text-center small text-primary"
                                        href="{{ route('markAsRead') }}">
                                        Marcar todas como leídas
                                    </a>
                                @endif
                            </div>
                        </li>
                    @endif
                </ul>
            </div>
        </div>
    </nav>
</header>
