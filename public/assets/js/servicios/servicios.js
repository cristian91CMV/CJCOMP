document.addEventListener("DOMContentLoaded", function () {
    const formEditar = document.getElementById("formEditarServicio");

    if (formEditar) {
        formEditar.addEventListener("submit", function (e) {
            const estadoActual =
                document.getElementById("estadoServicio").value;
            const estadoOriginal =
                document.getElementById("estadoOriginal").value;

            // Si cambia a finalizado y no era finalizado antes
            if (
                estadoActual === "finalizado" &&
                estadoOriginal !== "finalizado"
            ) {
                e.preventDefault();

                const nombreServicio = document.querySelector(
                    'input[name="nombre_servicio"]',
                ).value;

                AppUtils.confirm(
                    "¿Marcar servicio como FINALIZADO?",
                    `\n                        <div class="alert alert-warning mb-3">\n                            <strong class="text-dark">${nombreServicio}</strong>\n                        </div>\n                        <p class="text-dark">Una vez marcado como <strong>FINALIZADO</strong>, no se podrá revertir este estado.</p>\n                        <p class="text-muted small">El servicio pasará a modo "solo lectura" y solo podrás eliminarlo o generar PDF.</p>\n                    `,
                    {
                        confirmButtonText:
                            '<i class="bi bi-check-circle mr-2"></i>Sí, finalizar servicio',
                        cancelButtonText:
                            '<i class="bi bi-x-circle mr-2"></i>Cancelar',
                        confirmButtonColor: "#28a745",
                    },
                ).then((confirmed) => {
                    if (confirmed) {
                        formEditar.submit();
                    }
                });
            }
        });
    }
});
