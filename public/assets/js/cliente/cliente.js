window.verificarPassword = function (evt) {
    const password = document.getElementById("confirm_password_input").value;
    const errorDiv = document.getElementById("error-password");
    // Determinar el botón desde el evento o buscar el botón del contenedor
    const btn =
        (evt && (evt.currentTarget || evt.target)) ||
        document.querySelector("#pasoVerificacion button");

    if (btn) {
        btn.disabled = true;
        btn.innerHTML =
            '<span class="spinner-border spinner-border-sm"></span> Verificando...';
    }

    const token = document
        .querySelector('meta[name="csrf-token"]')
        .getAttribute("content");

    fetch("/verificar-password", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": token,
        },
        body: JSON.stringify({ password: password }),
    })
        .then((response) => response.json())
        .then((data) => {
            if (data.success) {
                document.getElementById("current_password_verified").value = password;
                document
                    .getElementById("pasoVerificacion")
                    .classList.add("d-none");
                document
                    .getElementById("formEdicionPerfil")
                    .classList.remove("d-none");
            } else {
                errorDiv.classList.remove("d-none");
                errorDiv.innerText = "La contraseña no es correcta.";
            }
        })
        .catch((error) => {
            console.error("Error:", error);
            errorDiv.classList.remove("d-none");
            errorDiv.innerText = "Error en el servidor. Intente más tarde.";
        })
        .finally(() => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = "Verificar";
            }
        });
};

$(document).ready(function () {
    // Previews de avatar usando AppUtils
    AppUtils.previewImage("imagen", "preview-imagen", {
        containerId: "preview-imagen",
        maxSize: 2 * 1024 * 1024,
    });
    AppUtils.previewImage("editar-imagen", "preview-editar-imagen", {
        containerId: "preview-editar-imagen",
        maxSize: 2 * 1024 * 1024,
    });

    // Verificar contraseña actual
    // Acepta el evento como parámetro para evitar depender de la variable global `event`
    $("#formEdicionPerfil").on("submit", function (e) {
        e.preventDefault();

        const form = this;
        const submitBtn = form.querySelector('button[type="submit"]');
        const errorDiv = document.getElementById("error-new-password");

        if (errorDiv) {
            errorDiv.classList.add("d-none");
            errorDiv.innerText = "";
        }

        const newPasswordInput = form.querySelector(
            'input[name="new_password"]',
        );
        const confirmInput = form.querySelector(
            'input[name="new_password_confirmation"]',
        );
        const newPassword = newPasswordInput ? newPasswordInput.value : "";
        const confirmPassword = confirmInput ? confirmInput.value : "";

        if (newPassword && newPassword !== confirmPassword) {
            Swal.fire({
                icon: "error",
                title: "Error",
                text: "La confirmación no coincide con la nueva contraseña.",
            });
            return;
        }

        let formData = new FormData(form);
        if (submitBtn) submitBtn.disabled = true;

        $.ajax({
            url: $(form).attr("action"),
            type: "POST",
            data: formData,
            contentType: false,
            processData: false,
            success: function (response) {
                if (response.success) {
                    $("#modalEditarPerfil").modal("hide");

                    Swal.fire({
                        title: "¡Éxito!",
                        icon: "success",
                        text: response.message,
                        showConfirmButton: false,
                        timer: 2000,
                        timerProgressBar: true,
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                    }).then(() => {
                        window.location.href = window.location.href;
                    });

                    setTimeout(function () {
                        location.reload();
                    }, 2500);
                }
            },
            error: function (xhr) {
                if (submitBtn) submitBtn.disabled = false;

                if (
                    xhr.status === 422 &&
                    xhr.responseJSON &&
                    xhr.responseJSON.errors
                ) {
                    const errors = xhr.responseJSON.errors;
                    let messages = Object.values(errors).flat().join("\n");

                    Swal.fire({
                        icon: "error",
                        title: "Errores de validación",
                        text: messages,
                        confirmButtonColor: "#dc3545",
                    });
                } else {
                    Swal.fire({
                        icon: "error",
                        title: "Error",
                        text: "Ocurrió un error al actualizar el perfil",
                        confirmButtonColor: "#dc3545",
                    });
                }
            },
            complete: function () {
                if (submitBtn) submitBtn.disabled = false;
            },
        });
    });
});
