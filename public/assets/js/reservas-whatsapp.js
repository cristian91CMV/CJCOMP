document.addEventListener("submit", function (event) {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches("form[data-swal-confirm]")) {
        return;
    }

    if (form.dataset.confirmed === "true") {
        return;
    }

    event.preventDefault();
    Swal.fire({
        icon: form.dataset.swalIcon || "warning",
        title: form.dataset.swalTitle || "¿Continuar?",
        text: form.dataset.swalConfirm,
        showCancelButton: true,
        confirmButtonText: form.dataset.swalButton || "Confirmar",
        cancelButtonText: "Cancelar",
        confirmButtonColor: "#dc3545",
        cancelButtonColor: "#64748b",
        reverseButtons: true,
    }).then(function (result) {
        if (!result.isConfirmed) {
            return;
        }

        form.dataset.confirmed = "true";
        form.submit();
    });
});
