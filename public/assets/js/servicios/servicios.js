document.addEventListener("DOMContentLoaded", function () {
    const fechaAgendada = document.querySelector('input[name="fecha_agendada"]');
    const fechaEstimada = document.querySelector(
        'input[name="fecha_estimada_entrega"]',
    );

    if (fechaAgendada && fechaEstimada) {
        const actualizarFechaMinima = () => {
            fechaEstimada.min = fechaAgendada.value || fechaAgendada.min;
        };

        fechaAgendada.addEventListener("change", actualizarFechaMinima);
        actualizarFechaMinima();
    }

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

                const esTecnico =
                    formEditar.dataset.serviceTechnician === "true";
                const mensaje = esTecnico
                    ? "<p class=\"text-dark\">El servicio quedará como historial. Después de finalizarlo no podrás editarlo ni eliminarlo; solo podrás consultar sus detalles y generar el PDF.</p>"
                    : "<p class=\"text-dark\">Una vez marcado como <strong>FINALIZADO</strong>, no se podrá revertir este estado.</p><p class=\"text-muted small\">El servicio pasará a modo de solo lectura y podrás eliminarlo o generar su PDF.</p>";

                AppUtils.confirm(
                    "¿Marcar servicio como FINALIZADO?",
                    `<div class="alert alert-warning mb-3"><strong>Este cambio es permanente.</strong></div>${mensaje}`,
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
