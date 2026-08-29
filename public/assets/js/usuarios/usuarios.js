function initUsuariosTable() {
    const opts = {
        language: {
            searchPlaceholder: "Buscar usuarios...",
            lengthMenu: "Mostrar _MENU_ registros",
            info: "Mostrando _START_ a _END_ de _TOTAL_ usuarios",
            infoEmpty: "No hay usuarios disponibles",
            infoFiltered: "(filtrado de _MAX_ usuarios totales)",
            zeroRecords: "No se encontraron usuarios",
            emptyTable: "No hay usuarios registrados en el sistema",
            paginate: {
                first: '<i class="bi bi-chevron-double-left"></i>',
                last: '<i class="bi bi-chevron-double-right"></i>',
                next: '<i class="bi bi-chevron-right"></i>',
                previous: '<i class="bi bi-chevron-left"></i>',
            },
        },
        columnDefs: [
            { orderable: false, targets: [5] },
            { searchable: false, targets: [5] },
            { className: "text-center", targets: [0, 5] },
        ],
        order: [[0, "desc"]],
        lengthMenu: [
            [5, 10, 25, 50, -1],
            [5, 10, 25, 50, "Todos"],
        ],
        dom: '<"row"<"col-6"l><"col-6 d-flex justify-content-end"f>><"row mt-3"<"col-sm-12"tr>><"row mt-3"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
    };

    return AppUtils.initDataTable("#tablaUsuarios", opts);
}

// Inicializar al cargar
$(document).ready(function () {
    if ($("#tablaUsuarios").length) initUsuariosTable();
});
