// ========================================
// ADMIN.JS - Funciones comunes del panel de administración
// ========================================

// Asegurar que AppUtils existe; si no, cargar desde utils (en dev ambos deberían existir)
if (!window.AppUtils) {
    // Si no está definido (posible en entornos donde utils.js no se haya incluido),
    // intentamos cargarlo dinámicamente (no bloqueante)
    const script = document.createElement("script");
    script.src = "/assets/js/utils/utils.js";
    document.head.appendChild(script);
}

// Reutilizar AppUtils para mostrar imagen (modal global en las vistas)
window.verImagenGrande = function (url, nombre) {
    const img = document.getElementById("imagenGrande");
    if (img) {
        img.src = url;
        img.alt = nombre;
    }
    $("#modalImagenGrande").modal("show");
};

// Confirmación delegada a AppUtils.confirmDelete
window.confirmarEliminacion = function (entity, id, nombre) {
    const run = () => {
        AppUtils.confirmDelete(entity, id, nombre).then((confirmed) => {
            if (confirmed) {
                const form = document.getElementById("formEliminar");
                form.action = `/admin/${entity}/${id}`;
                form.submit();
            }
        });
    };

    document.addEventListener("click", function (event) {
        if (!(event.target instanceof Element)) return;

        const deleteButton = event.target.closest("[data-delete-entity]");
        if (deleteButton) {
            window.confirmarEliminacion(
                deleteButton.dataset.deleteEntity,
                deleteButton.dataset.deleteId,
                deleteButton.dataset.deleteName,
            );
            return;
        }

        const pdfButton = event.target.closest("[data-generate-pdf]");
        if (pdfButton) {
            window.generarPDF(
                pdfButton.dataset.generatePdf,
                pdfButton.dataset.generateId,
            );
            return;
        }

        const image = event.target.closest("[data-preview-image]");
        if (image) {
            window.verImagenGrande(
                image.dataset.previewImage,
                image.dataset.previewName,
            );
        }
    });

    if (window.AppUtils) return run();

    // Cargar utils.js y luego ejecutar
    const script = document.createElement("script");
    script.src = "/assets/js/utils/utils.js";
    script.onload = run;
    document.head.appendChild(script);
};

// Generación de PDF movida a `assets/js/admin/pdf.js` para separación de responsabilidades.
