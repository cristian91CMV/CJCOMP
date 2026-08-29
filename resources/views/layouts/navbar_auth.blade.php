<nav class="navbar navbar-expand-md shadow-sm w-100">
        <div class="container-fluid px-3 px-md-4">

            @php

                $urlInicio = route('landing');

                if (auth()->check()) {
                    if (auth()->user()->hasRole('admin')) {
                        $urlInicio = route('admin.dashboard');
                    } elseif (auth()->user()->hasRole('cliente')) {
                        $urlInicio = route('cliente.inicio');
                    }
                }
            @endphp

            <a href="{{ $urlInicio }}" class="navbar-brand d-flex align-items-center flex-shrink-0">
                <div class="bg-info rounded-circle d-flex align-items-center justify-content-center"
                    style="width:35px; height:35px; min-width: 35px;">
                    <img src="{{ asset('assets/img/misc/Cheddar Gothic Serif.png') }}" alt="CJ COMP"
                        class="img-fluid rounded-circle">
                </div>
                <span class="ml-2 font-weight-bold text-white d-sm-none d-md-inline">CJ COMP</span>
            </a>

            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarSupportedContent">
                <ul class="navbar-nav ml-auto">

                    @guest
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('login') }}"><i class="bi bi-person-circle"></i> Acceder</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('register') }}"><i class="bi bi-person-plus"></i>
                                Registro</a>
                        </li>
                    @else
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-toggle="dropdown">
                                <span id="header-name">{{ Auth::user()->name }}</span>
                            </a>

                            <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item" href="{{ route('logout') }}"
                                    onclick="event.preventDefault();
                               document.getElementById('logout-form').submit();">
                                    Cerrar sesión
                                </a>

                                <form id="logout-form" action="{{ route('logout') }}" method="POST">
                                    @csrf
                                </form>
                            </div>
                        </li>
                    @endguest

                </ul>
            </div>
        </div>
    </nav>
