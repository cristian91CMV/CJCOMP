function initServiciosTable() {
    const opts = {
        language: {
            searchPlaceholder: "Buscar servicios...",
            lengthMenu: "Mostrar _MENU_ registros",
            info: "Mostrando _START_ a _END_ de _TOTAL_ servicios",
            infoEmpty: "No hay servicios disponibles",
            infoFiltered: "(filtrado de _MAX_ servicios totales)",
            zeroRecords: "No se encontraron servicios",
            emptyTable: "No hay servicios registrados en el sistema",
            paginate: {
                first: '<i class="bi bi-chevron-double-left"></i>',
                last: '<i class="bi bi-chevron-double-right"></i>',
                next: '<i class="bi bi-chevron-right"></i>',
                previous: '<i class="bi bi-chevron-left"></i>',
            },
        },
        columnDefs: [
            { orderable: false, targets: [9] },
            { searchable: false, targets: [9] },
            { className: "text-center", targets: [0, 3, 9] },
        ],
        order: [[0, "desc"]],
        lengthMenu: [
            [5, 10, 25, 50, -1],
            [5, 10, 25, 50, "Todos"],
        ],
        dom: '<"row"<"col-6"l><"col-6 d-flex justify-content-end"f>><"row mt-3"<"col-sm-12"tr>><"row mt-3"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
    };

    return AppUtils.initDataTable("#tablaServicios", opts);
}

// Inicializar al cargar
$(document).ready(function () {
    if ($("#tablaServicios").length) initServiciosTable();
});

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
