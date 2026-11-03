// ========================================
// UTILS.JS - AppUtils (lógica compartida)
// ========================================

window.AppUtils = (function () {
    // Internal flag for injected animations
    let animationsInjected = false;

    function injectAnimations() {
        if (animationsInjected) return;
        const style = document.createElement("style");
        style.id = "apputils-animations";
        style.textContent = `
            @keyframes fadeIn {
                from { opacity: 0; transform: translateY(10px); }
                to { opacity: 1; transform: translateY(0); }
            }
        `;
        document.head.appendChild(style);
        animationsInjected = true;
    }

    // Image preview helper
    function previewImage(input, previewImg, opts) {
        const inputEl =
            typeof input === "string" ? document.getElementById(input) : input;
        const previewEl =
            typeof previewImg === "string"
                ? document.getElementById(previewImg)
                : previewImg;
        const container =
            opts && opts.containerId
                ? document.getElementById(opts.containerId)
                : previewEl
                  ? previewEl.parentElement
                  : null;
        const maxSize = (opts && opts.maxSize) || 2 * 1024 * 1024;

        if (!inputEl || !previewEl) return function () {};

        const handler = function (e) {
            const file = e.target.files[0];
            // Helper to hide preview using Bootstrap utilities
            const hidePreview = () => {
                if (previewEl) previewEl.classList.add("d-none");
                if (container && container !== previewEl)
                    container.classList.add("d-none");
            };

            if (!file) {
                hidePreview();
                return;
            }

            if (!file.type.startsWith("image/")) {
                AppUtils.showError("Solo se permiten imágenes");
                inputEl.value = "";
                hidePreview();
                return;
            }

            if (file.size > maxSize) {
                AppUtils.showError(
                    "La imagen no puede superar los " +
                        Math.round(maxSize / 1024 / 1024) +
                        "MB",
                );
                inputEl.value = "";
                hidePreview();
                return;
            }

            const reader = new FileReader();
            reader.onload = function (ev) {
                previewEl.src = ev.target.result;
                // Mostrar quitando la clase d-none y dejando display por defecto
                if (previewEl) previewEl.classList.remove("d-none");
                if (container && container !== previewEl) {
                    container.classList.remove("d-none");
                    container.style.display = "";
                }
            };
            reader.readAsDataURL(file);
        };

        inputEl.addEventListener("change", handler);
        return handler;
    }

    // SweetAlert wrappers
    function showLoading(title = "Procesando...", html = "") {
        Swal.fire({
            title: title,
            html: html,
            allowOutsideClick: false,
            showConfirmButton: false,
            didOpen: () => Swal.showLoading(),
        });
    }

    function closeLoading() {
        Swal.close();
    }

    function showSuccess(title = "¡Éxito!", text = "") {
        return Swal.fire({
            icon: "success",
            title: title,
            text: text,
            confirmButtonColor: "#06b6d4",
        });
    }

    function showError(title = "Error", text = "") {
        return Swal.fire({
            icon: "error",
            title: title,
            text: text,
            confirmButtonColor: "#dc3545",
        });
    }

    function showWarning(title = "Atención", text = "") {
        return Swal.fire({
            icon: "warning",
            title: title,
            text: text,
            confirmButtonColor: "#dc3545",
        });
    }

    function confirm(title, html, options = {}) {
        const cfg = Object.assign(
            {
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#0f172a",
                cancelButtonColor: "#6c757d",
                confirmButtonText: "Confirmar",
                cancelButtonText: "Cancelar",
                reverseButtons: true,
            },
            options,
        );

        return Swal.fire(Object.assign({ title, html }, cfg)).then(
            (res) => res.isConfirmed,
        );
    }

    function confirmDelete(entity, id, name) {
        return confirm(
            `¿Eliminar ${entity.replace(/_/g, " ")}?`,
            `\n                <p class="mb-2">Estás a punto de eliminar:</p>\n                <div class="alert alert-warning"><strong>${name}</strong></div>\n                <small class="text-muted">Esta acción no se puede deshacer</small>\n`,
            {
                confirmButtonColor: "#dc3545",
                confirmButtonText: "Sí, eliminar",
            },
        );
    }

    return {
        injectAnimations,
        previewImage,
        showLoading,
        closeLoading,
        showSuccess,
        showError,
        showWarning,
        confirm,
        confirmDelete,
    };
})();
