// ========================================
// EVIDENCIAS.JS - Lógica relacionada a evidencias
// ========================================

// Preview de imagen usando AppUtils
AppUtils.previewImage("inputEvidencia", "imgPreviewEvidencia", {
    containerId: "previewEvidencia",
    maxSize: 2 * 1024 * 1024,
});

/**
 * Guardar evidencia vía AJAX
 */
let evidenciaGuardando = false;

window.guardarEvidencia = function () {
    // Evitar doble envío / doble preloader
    if (evidenciaGuardando) return;
    evidenciaGuardando = true;

    const form = document.getElementById("formAgregarEvidencia");
    const formData = new FormData(form);
    const servicioIdEl = document.getElementById("servicioId");
    const servicioId = servicioIdEl ? servicioIdEl.value : null;

    // Validar que se haya seleccionado una imagen
    const inputImagen = document.getElementById("inputEvidencia");
    if (!inputImagen || !inputImagen.files.length) {
        evidenciaGuardando = false;
        return AppUtils.showWarning(
            "Imagen requerida",
            "Debes seleccionar una imagen para la evidencia",
        );
    }

    // Deshabilitar botones de envío para evitar que algún handler muestre otro preloader
    const submitButtons = form.querySelectorAll(
        'button[type="submit"], button[data-action="guardar-evidencia"]',
    );
    submitButtons.forEach((b) => (b.disabled = true));

    // Mostrar loading (un único preloader)
    AppUtils.showLoading(
        "Guardando evidencia...",
        '<div class="text-info" role="status"></div>',
    );

    // Enviar petición AJAX
    $.ajax({
        url: form.dataset.storeUrl || `/admin/servicios/${servicioId}/evidencias`,
        type: "POST",
        data: formData,
        processData: false,
        contentType: false,
        headers: {
            "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
        },
        success: function (response) {
            // Restaurar estado (en caso de que no recarguemos la página)
            evidenciaGuardando = false;
            submitButtons.forEach((b) => (b.disabled = false));

            // Cerrar loader antes de mostrar resultado
            AppUtils.closeLoading();

            if (response.success) {
                AppUtils.showSuccess(
                    "¡Evidencia guardada!",
                    "La evidencia se agregó correctamente",
                ).then(() => {
                    if (!$("#modalAgregarEvidencia").length) {
                        window.location = response.redirect ||
                            "/admin/servicios/" + servicioId + "/edit";
                        return;
                    }
                    $("#modalAgregarEvidencia").modal("hide");
                    form.reset();
                    if (document.getElementById("previewEvidencia")) {
                        document.getElementById(
                            "previewEvidencia",
                        ).style.display = "none";
                    }
                    location.reload();
                });
            } else {
                AppUtils.showError(
                    "Error",
                    response.message ||
                        "No se pudo guardar la evidencia. Intenta de nuevo.",
                );
            }
        },
        error: function (xhr) {
            evidenciaGuardando = false;
            submitButtons.forEach((b) => (b.disabled = false));

            let errorMsg = "Error al guardar la evidencia";

            if (xhr.responseJSON && xhr.responseJSON.errors) {
                const errors = xhr.responseJSON.errors;
                errorMsg = Object.values(errors).flat().join("\n");
            } else if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMsg = xhr.responseJSON.message;
            } else if (xhr.status === 401 || xhr.status === 419) {
                errorMsg = "La sesión expiró. Recarga la página e inténtalo nuevamente.";
            } else if (xhr.status === 403 || xhr.status === 404) {
                errorMsg =
                    "No tienes permiso para modificar esta evidencia o el servicio ya está finalizado.";
            } else if (xhr.status === 413) {
                errorMsg = "La imagen supera el tamaño máximo permitido de 2 MB.";
            } else if (xhr.status) {
                errorMsg += ` (HTTP ${xhr.status})`;
            }

            // Cerrar loader antes de mostrar error
            AppUtils.closeLoading();

            AppUtils.showError("Error", errorMsg);
        },
    });
};

/**
 * Eliminar evidencia
 */
window.eliminarEvidencia = function (evidenciaId) {
    AppUtils.confirmDelete("evidencia", evidenciaId, "esta evidencia").then(
        (confirmed) => {
            if (!confirmed) return;

            AppUtils.showLoading(
                "Eliminando evidencia...",
                '<div class="spinner-border text-danger" role="status"></div>',
            );

            $.ajax({
                url: `/admin/evidencias/${evidenciaId}`,
                type: "DELETE",
                headers: {
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr(
                        "content",
                    ),
                },
                success: function (response) {
                    AppUtils.closeLoading();
                    if (response.success) {
                        AppUtils.showSuccess(
                            "¡Eliminada!",
                            "La evidencia se eliminó correctamente",
                        );
                        // Remover elemento del DOM
                        $(
                            `.evidencia-item[data-evidencia-id="${evidenciaId}"]`,
                        ).fadeOut(400, function () {
                            $(this).remove();

                            if ($(".evidencia-item").length === 0) {
                                $("#contenedorEvidencias").html(`
                                <div class="text-center py-5" id="mensajeSinEvidencias">
                                    <i class="bi bi-image d-block mb-3 text-muted" style="font-size: 3rem;"></i>
                                    <p class="text-muted">No hay evidencias registradas para este servicio.</p>
                                    <button type="button" class="btn btn-info rounded-pill" data-toggle="modal" data-target="#modalAgregarEvidencia">
                                        <i class="bi bi-plus-circle mr-2"></i>Agregar primera evidencia
                                    </button>
                                </div>
                            `);
                            } else {
                                renumerarEvidencias();
                            }
                        });
                    }
                },
                error: function () {
                    AppUtils.closeLoading();
                    AppUtils.showError(
                        "Error",
                        "No se pudo eliminar la evidencia",
                    );
                },
            });
        },
    );
};

/**
 * Renumerar evidencias después de eliminar
 */
window.renumerarEvidencias = function () {
    $(".evidencia-item").each(function (index) {
        $(this)
            .find("h5")
            .text("Evidencia - " + (index + 1));
    });
};
