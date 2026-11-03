const roleColors = {
    admin: "#17a2b8",
    cliente: "#28a745",
};
const defaultRoleColor = "#6c757d";

$(document).on("change", ".role-select", function () {
    const selectEl = this;
    const url = selectEl.dataset.url;
    const role = selectEl.value;
    selectEl.style.backgroundColor = roleColors[role] || defaultRoleColor;

    fetch(url, {
        method: "PATCH",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": document
                .querySelector('meta[name="csrf-token"]')
                .getAttribute("content"),
            Accept: "application/json",
        },
        body: JSON.stringify({ rol: role }),
    })
        .then((response) => response.json())
        .then((data) => {
            if (data.success) {
                Swal.fire({
                    icon: "success",
                    title: "¡Rol actualizado!",
                    text: data.message,
                    showConfirmButton: false,
                    timer: 1500,
                    timerProgressBar: true,
                });
            } else {
                Swal.fire({
                    icon: "error",
                    title: "Error",
                    text: data.error || "No se pudo cambiar el rol",
                });
                location.reload();
            }
        })
        .catch((error) => {
            console.error("Error:", error);
            Swal.fire({
                icon: "error",
                title: "Error",
                text: "Error de conexión",
            });
            location.reload();
        });
});
