{{-- Componente de Notificaciones Inteligentes CJ COMP --}}
<div class="notificaciones-container">
    {{-- Mensajes de Éxito o Estatus --}}
    @if (session('status') || session('success'))
        <div class="alert alert-custom alert-dismissible fade show border-0 shadow-lg" role="alert" data-aos="fade-left"
            style="border-left: 4px solid #06b6d4 !important;">
            <div class="d-flex align-items-center">
                <div class="mr-3">
                    <i class="bi bi-check-circle-fill text-cyan" style="font-size: 1.5rem;"></i>
                </div>
                <div>
                    <strong class="text-cyan">¡Éxito!</strong><br>
                    <span class="small">{{ session('status') ?? session('success') }}</span>
                </div>
            </div>
            <button type="button" class="close text-white" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    {{-- Mensajes de Error (Validación o Login) --}}
    @if ($errors->any())
        <div class="alert alert-custom alert-dismissible fade show border-0" role="alert" data-aos="fade-left"
            style="border-left: 4px solid #ff4b5c !important;">
            <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill text-danger mr-3" style="font-size: 1.5rem;"></i>
                <div>
                    <strong class="text-danger">Atención:</strong><br>
                    <span class="small">{{ $errors->first() }}</span> {{-- Esto muestra "Estas credenciales no coinciden..." --}}
                </div>
            </div>
            <button type="button" class="close text-white" data-dismiss="alert">&times;</button>
        </div>
    @endif
</div>

<style>
    .notificaciones-container {
        position: fixed;
        top: 100px;
        /* Bajado un poco para que no lo tape el header sticky */
        right: clamp(8px, 2vw, 20px);
        z-index: 10000;
        pointer-events: none;
        width: min(400px, calc(100vw - 32px));
        /* Permite hacer click a lo que hay detrás si no hay alerta */
    }

    .alert-custom {
        pointer-events: auto;
        /* Reactiva clicks para la alerta */
        background: #0f172a;
        color: white;
        width: 100%;
        min-width: 0;
        max-width: 100%;
        border-radius: 15px;
        margin-bottom: 10px;
        backdrop-filter: blur(10px);
    }

    .text-cyan {
        color: #06b6d4 !important;
    }

    .close:focus {
        outline: none;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Auto-cerrar alertas después de 2.5 segundos
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert-custom');
            alerts.forEach(function(alert) {
                // Si Bootstrap está cargado, usamos su método, si no, lo removemos manualmente
                if (window.jQuery && typeof jQuery.prototype.alert === 'function') {
                    $(alert).alert('close');
                } else {
                    alert.classList.remove('show');
                    setTimeout(() => alert.remove(), 150);
                }
            });
        }, 2500);

        // Cerrar alertas al hacer click en la "X" (Delegación de eventos en vanilla JS)
        document.addEventListener('click', function(event) {
            if (event.target.closest('.alert-custom .close')) {
                const alert = event.target.closest('.alert-custom');
                if (window.jQuery && typeof jQuery.prototype.alert === 'function') {
                    $(alert).alert('close');
                } else {
                    alert.classList.remove('show');
                    setTimeout(() => alert.remove(), 150);
                }
            }
        });
    });
</script>
