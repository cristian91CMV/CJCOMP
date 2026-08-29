<script src="{{ url('/assets/js/jquery-3.7.1.min.js') }}"></script>
<script src="{{ url('assets/js/datatables.min.js') }}"></script>
<script src="{{ url('assets/js/sweetalert2@11.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.min.js"></script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>
    AOS.init({
        duration: 1000,
        once: true
    });
</script>

<script src="{{ asset('assets/js/utils/utils.js') }}"></script>
<script src="{{ asset('assets/js/cliente/cliente.js') }}"></script>
<script src="{{ asset('assets/js/producto/productos.js') }}"></script>
<script src="{{ asset('assets/js/servicios/servicios.js') }}"></script>
<script src="{{ asset('assets/js/evidencias/evidencias.js') }}"></script>
<script src="{{ asset('assets/js/admin/admin.js') }}"></script>
<script src="{{ asset('assets/js/admin/pdf.js') }}"></script>


<script>
    window.appConfig = {
        verifyPasswordUrl: "{{ route('password.confirm.ajax') }}",
        csrfToken: "{{ csrf_token() }}"
    };
</script>
