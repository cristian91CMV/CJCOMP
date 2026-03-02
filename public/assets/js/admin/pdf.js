window.descargarPDF = function (url) {
    Swal.fire({
        title: "Generando Reporte",
        html: `
            <div class="py-3">
                <div class="spinner-border text-info mb-3" role="status"></div>
                <p class="mb-0">Preparando el documento técnico...</p>
                <small class="text-muted">El PDF se abrirá en una nueva pestaña.</small>
            </div>
        `,
        allowOutsideClick: false,
        showConfirmButton: false,
        timer: 2500,
        timerProgressBar: true,
        didOpen: () => {
            setTimeout(() => {
                const nuevaPestana = window.open(url, "_blank");

                if (
                    !nuevaPestana ||
                    nuevaPestana.closed ||
                    typeof nuevaPestana.closed == "undefined"
                ) {
                    Swal.fire({
                        title: "Popup Bloqueado",
                        text: "Por favor, permite los popups para visualizar el PDF.",
                        icon: "warning",
                        confirmButtonText: "Entendido",
                    });
                }
            }, 2500);
        },
    });
};

window.generarPDF = function (entityOrId, maybeId) {
    let entity = "servicios";
    let id;

    if (typeof maybeId === "undefined") {
        id = entityOrId;
    } else {
        entity = entityOrId;
        id = maybeId;
    }

    const url = `/admin/${entity}/${id}/pdf`;
    descargarPDF(url);
};
