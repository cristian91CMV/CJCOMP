function initProductosTable() {
    const opts = {
        language: {
            searchPlaceholder: "Buscar productos...",
            lengthMenu: "Mostrar _MENU_ registros",
            info: "Mostrando _START_ a _END_ de _TOTAL_ productos",
            infoEmpty: "No hay productos disponibles",
            infoFiltered: "(filtrado de _MAX_ productos totales)",
            zeroRecords: "No se encontraron productos",
            emptyTable: "No hay productos registrados en el sistema",
            paginate: {
                first: '<i class="bi bi-chevron-double-left"></i>',
                last: '<i class="bi bi-chevron-double-right"></i>',
                next: '<i class="bi bi-chevron-right"></i>',
                previous: '<i class="bi bi-chevron-left"></i>',
            },
        },
        columnDefs: [
            { orderable: false, targets: [10] },
            { searchable: false, targets: [10] },
            { className: "text-center", targets: [0, 1, 10] },
        ],
        order: [[0, "desc"]],
        lengthMenu: [
            [5, 10, 25, 50, -1],
            [5, 10, 25, 50, "Todos"],
        ],
        dom: '<"row"<"col-6"l><"col-6 d-flex justify-content-end"f>><"row mt-3"<"col-sm-12"tr>><"row mt-3"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
        buttons: [
            {
                extend: "excelHtml5",
                text: '<i class="bi bi-file-earmark-excel"></i> Excel',
                className: "btn btn-success btn-sm mr-2",
                exportOptions: { columns: [0, 2, 3, 4, 5, 6, 7, 8, 9] },
            },
            {
                extend: "pdfHtml5",
                text: '<i class="bi bi-file-earmark-pdf"></i> PDF',
                className: "btn btn-danger btn-sm mr-2",
                orientation: "landscape",
                pageSize: "A4",
                exportOptions: { columns: [0, 2, 3, 4, 5, 6, 7, 8, 9] },
            },
            {
                extend: "print",
                text: '<i class="bi bi-printer"></i> Imprimir',
                className: "btn btn-secondary btn-sm",
                exportOptions: { columns: [0, 2, 3, 4, 5, 6, 7, 8, 9] },
            },
        ],
    };

    return AppUtils.initDataTable("#tablaProductos", opts);
}

// Inicializar al cargar
$(document).ready(function () {
    if ($("#tablaProductos").length) initProductosTable();
});
