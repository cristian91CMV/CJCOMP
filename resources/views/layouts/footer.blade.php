<footer id="footer" class="footer w-100">
    <div class="container-fluid">
        <div class="row gy-3 px-3 px-md-4 py-3 py-md-4">
            <div class="col-6 col-sm-6 col-md-4 col-lg-4">
                <a href="#" class="text-decoration-none"><span class="h4 h5 text-white fw-bold">CJ COMP</span></a>
                <div class="pt-3 small opacity-75">
                    <p class="mb-1"> <i class="bi bi-geo-alt"></i> EL ALTO - LA PAZ BOLIVIA</p>
                    <p class="mb-1">Villa dolores</p>
                    <p class="mt-3"><i class="bi bi-telephone"></i><strong> Tel:</strong> 77721275</p>
                    <p><strong><i class="bi bi-envelope"></i> Email:</strong> <span
                            class="d-block d-md-inline text-break">cjcompsite2025@gmail.com</span></p>
                </div>
                <div class="social-links d-flex mt-3 mt-md-4">
                    <a href="https://www.facebook.com/profile.php?id=61582579953069" aria-label="Facebook"><i
                            class="bi bi-facebook"></i></a>
                    <a href="#" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                </div>
            </div>

            <div class="col-6 col-sm-6 col-md-4 col-lg-4 footer-links">
                <h4 class="mb-3 mb-md-4"> <i class="bi bi-gear"></i> Nuestros Servicios</h4>
                <ul class="list-unstyled">
                    @if (Auth::check() && Auth::user()->hasRole('admin'))
                        <li class="mb-2"><a href="#"> <i class="bi bi-laptop"></i> Diseño Web</a></li>
                        <li class="mb-2"><a href="{{ route('admin.productos.index') }}"> <i class="bi bi-cart"></i>
                                Gestión de Productos</a></li>
                        <li class="mb-2"><a href="{{ route('admin.servicios.index') }}"> <i class="bi bi-tools"></i>
                                Soporte Técnico</a></li>
                    @elseif (Auth::check() && Auth::user()->hasRole('tecnico'))
                        <li class="mb-2"><a href="#"> <i class="bi bi-laptop"></i> Diseño Web</a></li>
                        <li class="mb-2"><a href="{{ route('tecnico.productos.index') }}"> <i class="bi bi-cart"></i>
                                Consulta de Productos</a></li>
                        <li class="mb-2"><a href="{{ route('tecnico.servicios.index') }}"> <i class="bi bi-tools"></i>
                                Servicios Asignados</a></li>
                    @else
                        <li class="mb-2"><a href="#"> <i class="bi bi-laptop"></i> Diseño Web</a></li>
                        <li class="mb-2"><a href="{{ route('public.productos') }}"> <i class="bi bi-cart"></i> Gestión
                                de Productos</a></li>
                        <li class="mb-2"><a href="{{ route('public.servicios') }}"> <i class="bi bi-tools"></i>
                                Soporte Técnico</a></li>
                    @endif
                </ul>
            </div>

            <div class="col-12 col-sm-12 col-md-4 col-lg-4 footer-links text-center">
                <p class="small mb-2 mt-3">© Copyright <strong>CJ-COMP</strong>. <br>Todos los derechos reservados</p>
                <div class="mt-2 small opacity-50">DISEÑADO POR <strong>CMV</strong></div>
                <div class="mt-2 font-weight-bold">Esta es una version en constante desarrollo</div>
                <div><strong>Ver 1.0.0</strong></div>
            </div>
        </div>
    </div>
</footer>
