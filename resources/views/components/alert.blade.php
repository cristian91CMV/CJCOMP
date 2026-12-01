@if (session('status') || session('success'))
    <div class="alert alert-custom alert-dismissible fade show border-0 shadow-lg" role="alert"
         data-aos="fade-left" style="background: #0f172a; border-left: 4px solid #06b6d4 !important; color: white;">

        <div class="d-flex align-items-center">
            <div class="mr-3">
                <i class="bi bi-check-circle-fill text-cyan" style="font-size: 1.5rem;"></i>
            </div>
            <div>
                <strong class="text-cyan">¡Éxito!</strong><br>
                <span class="small">{{ session('status') ?? session('success') }}</span>
            </div>
        </div>

        <button type="button" class="close text-white" data-dismiss="alert" aria-label="Close" style="outline: none;">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-custom alert-dismissible fade show border-0 shadow-lg" role="alert"
         data-aos="fade-left" style="background: #0f172a; border-left: 4px solid #ff4b5c !important; color: white;">

        <div class="d-flex align-items-center">
            <div class="mr-3">
                <i class="bi bi-exclamation-triangle-fill text-danger" style="font-size: 1.5rem;"></i>
            </div>
            <div>
                <strong class="text-danger">Revisa los datos:</strong><br>
                <ul class="mb-0 small pl-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>

        <button type="button" class="close text-white" data-dismiss="alert" aria-label="Close" style="outline: none;">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

<style>
    .alert-custom {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        width: min(400px, calc(100vw - 40px));
        min-width: 0;
        border-radius: 12px;
    }
    .text-cyan { color: #06b6d4; }
</style>
