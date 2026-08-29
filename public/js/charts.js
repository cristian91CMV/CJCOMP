// Esperar a que el DOM esté listo
document.addEventListener("DOMContentLoaded", function () {
    console.log("Datos de Clientes recibidos:", datosClientes);
    console.log("Array porMes:", datosClientes.porMes);

    // Colores personalizados para los gráficos
    const colors = {
        cyan: "#06b6d4",
        lightCyan: "rgba(6, 182, 212, 0.1)",
        borderCyan: "rgba(6, 182, 212, 0.5)",
        white: "#ffffff",
        lightGray: "rgba(255, 255, 255, 0.1)",
        borderGray: "rgba(255, 255, 255, 0.3)",
        info: "#0dcaf0",
        success: "#198754",
        warning: "#ffc107",
        danger: "#dc3545",
    };

    const commonOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                labels: {
                    color: colors.white,
                    font: {
                        size: 12,
                        weight: "bold",
                    },
                },
                position: "top",
            },
        },
        scales: {
            x: {
                grid: {
                    color: colors.borderGray,
                    drawBorder: false,
                },
                ticks: {
                    color: colors.white,
                },
            },
            y: {
                grid: {
                    color: colors.borderGray,
                    drawBorder: false,
                },
                ticks: {
                    color: colors.white,
                },
            },
        },
    };

    // Gráfico 1: Ventas de Productos Mensuales
    const ctx1 = document.getElementById("chartVentas").getContext("2d");
    const chartVentas = new Chart(ctx1, {
        type: "line",
        data: {
            labels: datosVentas.meses,
            datasets: [
                {
                    label: "Ventas Mensuales (Bs)",
                    data: datosVentas.mensuales,
                    borderColor: colors.cyan,
                    backgroundColor: colors.lightCyan,
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: colors.cyan,
                    pointBorderColor: colors.white,
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7,
                },
            ],
        },
        options: {
            ...commonOptions,
            plugins: {
                ...commonOptions.plugins,
                title: {
                    display: true,
                    text: "Ventas Mensuales del Año",
                    color: colors.white,
                },
            },
        },
    });

    // Gráfico 2: Servicios Agendados vs Finalizados
    const meses = [
        "Ene",
        "Feb",
        "Mar",
        "Abr",
        "May",
        "Jun",
        "Jul",
        "Ago",
        "Sep",
        "Oct",
        "Nov",
        "Dic",
    ];
    const agendadosPorMes = datosServicios.porMes.map((item) => item.agendados);
    const finalizadosPorMes = datosServicios.porMes.map(
        (item) => item.finalizados,
    );

    const ctx2 = document.getElementById("chartServicios").getContext("2d");
    const chartServicios = new Chart(ctx2, {
        type: "bar",
        data: {
            labels: meses,
            datasets: [
                {
                    label: "Agendados",
                    data: agendadosPorMes,
                    backgroundColor: colors.info,
                    borderColor: colors.cyan,
                    borderWidth: 2,
                    borderRadius: 5,
                },
                {
                    label: "Finalizados",
                    data: finalizadosPorMes,
                    backgroundColor: colors.success,
                    borderColor: "#1a7644",
                    borderWidth: 2,
                    borderRadius: 5,
                },
            ],
        },
        options: {
            ...commonOptions,
            scales: {
                ...commonOptions.scales,
                y: {
                    ...commonOptions.scales.y,
                    beginAtZero: true,
                },
            },
        },
    });

    // Gráfico 3: Registros de Clientes por Mes
    const ctx3 = document.getElementById("chartClientes").getContext("2d");

    // Validar que los datos sean un array
    const clientesData = Array.isArray(datosClientes.porMes)
        ? datosClientes.porMes
        : [];
    console.log("Datos para el gráfico de clientes:", clientesData);

    const chartClientes = new Chart(ctx3, {
        type: "line",
        data: {
            labels: meses,
            datasets: [
                {
                    label: "Clientes Registrados",
                    data: clientesData,
                    borderColor: colors.cyan,
                    backgroundColor: "rgba(6, 182, 212, 0.15)",
                    borderWidth: 3,
                    fill: true,
                    tension: 0.3,
                    pointBackgroundColor: colors.cyan,
                    pointBorderColor: colors.white,
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7,
                },
            ],
        },
        options: {
            ...commonOptions,
            scales: {
                ...commonOptions.scales,
                y: {
                    ...commonOptions.scales.y,
                    beginAtZero: true,
                },
            },
        },
    });
});
