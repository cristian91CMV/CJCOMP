<script src="{{ url('/assets/js/jquery-3.7.1.min.js') }}"></script>
<script src="{{ url('assets/js/sweetalert2@11.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.min.js"></script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js" defer></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (window.AOS) {
            window.AOS.init({
                duration: 600,
                once: true,
                offset: 40
            });
        }
    });
</script>

<script src="{{ asset('assets/js/utils/utils.js') }}"></script>
<script src="{{ asset('assets/js/password-toggle.js') }}"></script>
@if (auth()->check())
    <script src="{{ asset('assets/js/cliente/cliente.js') }}"></script>
@endif
@if (request()->routeIs('admin.servicios.create', 'admin.servicios.edit', 'tecnico.servicios.create', 'tecnico.servicios.edit'))
    <script src="{{ asset('assets/js/servicios/servicios.js') }}"></script>
@endif
@if (request()->routeIs(
        'admin.servicios.edit',
        'tecnico.servicios.edit',
        'admin.evidencias.create',
        'admin.evidencias.edit',
        'tecnico.evidencias.create',
        'tecnico.evidencias.edit'
    ))
    <script src="{{ asset('assets/js/evidencias/evidencias.js') }}"></script>
@endif
@if (request()->routeIs('admin.usuarios.index'))
    <script src="{{ asset('assets/js/usuarios/usuarios.js') }}"></script>
@endif
@if (request()->routeIs('admin.*', 'tecnico.*'))
    <script src="{{ asset('assets/js/admin/admin.js') }}"></script>
@endif
@if (request()->routeIs('admin.*', 'tecnico.*', 'public.servicios.show'))
    <script src="{{ asset('assets/js/admin/pdf.js') }}"></script>
@endif

<script>
    window.appConfig = {
        verifyPasswordUrl: "{{ route('password.confirm.ajax') }}",
        csrfToken: "{{ csrf_token() }}"
    };
</script>
@if ($usesLivewire ?? false)
    @livewireScripts
@endif
