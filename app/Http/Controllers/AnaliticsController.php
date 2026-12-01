<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Servicio;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AnaliticsController extends Controller
{
    public function index()
    {
        // Obtener datos de ventas de productos
        $ventasProductos = $this->getVentasProductos();

        // Obtener datos de servicios
        $serviciosData = $this->getServiciosData();

        // Obtener datos de clientes
        $clientesData = $this->getClientesData();

        return view('admin.analitycs', [
            'ventasProductos' => $ventasProductos,
            'serviciosData' => $serviciosData,
            'clientesData' => $clientesData,
        ]);
    }

    /**
     * Obtener ventas de productos mensuales y anuales
     */
    private function getVentasProductos()
    {
        $anioActual = Carbon::now()->year;
        $driver = DB::connection()->getDriverName();
        $mesExpression = $driver === 'sqlite'
            ? "CAST(strftime('%m', ventas.fecha) AS INTEGER)"
            : 'MONTH(ventas.fecha)';
        $anioExpression = $driver === 'sqlite'
            ? "CAST(strftime('%Y', ventas.fecha) AS INTEGER)"
            : 'YEAR(ventas.fecha)';

        $ventasConfirmadas = DB::table('detalle_venta')
            ->join('ventas', 'ventas.id', '=', 'detalle_venta.venta_id')
            ->where('ventas.estado', 'confirmada')
            ->whereNull('ventas.anulado_at')
            ->whereNull('ventas.devuelta_at');

        // Ventas mensuales del año actual
        $ventasMensuales = (clone $ventasConfirmadas)
            ->selectRaw("$mesExpression as mes, ROUND(SUM(detalle_venta.cantidad * detalle_venta.precio_unitario), 2) as total")
            ->whereRaw("$anioExpression = ?", [$anioActual])
            ->groupByRaw($mesExpression)
            ->orderByRaw($mesExpression)
            ->get()
            ->toArray();

        // Convertir a arrays para el gráfico
        $meses = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        $dataMensuales = array_fill(0, 12, 0);

        foreach ($ventasMensuales as $venta) {
            $dataMensuales[$venta->mes - 1] = $venta->total;
        }

        // Ventas anuales del último año
        $ventasAnuales = (clone $ventasConfirmadas)
            ->selectRaw("$anioExpression as anio, ROUND(SUM(detalle_venta.cantidad * detalle_venta.precio_unitario), 2) as total")
            ->whereRaw("$anioExpression >= ?", [Carbon::now()->subYear()->year])
            ->groupByRaw($anioExpression)
            ->orderByRaw($anioExpression)
            ->get()
            ->toArray();

        return [
            'meses' => $meses,
            'mensuales' => $dataMensuales,
            'anuales' => $ventasAnuales,
        ];
    }

    /**
     * Obtener datos de servicios agendados y finalizados
     */
    private function getServiciosData()
    {
        $anioActual = Carbon::now()->year;

        $driver = DB::connection()->getDriverName();
        $mesAgendadoExpression = $driver === 'sqlite'
            ? "CAST(strftime('%m', fecha_agendada) AS INTEGER)"
            : 'MONTH(fecha_agendada)';
        $mesFinalizacionExpression = $driver === 'sqlite'
            ? "CAST(strftime('%m', fecha_finalizacion) AS INTEGER)"
            : 'MONTH(fecha_finalizacion)';

        $agendadosPorMes = Servicio::query()
            ->selectRaw("$mesAgendadoExpression as mes, COUNT(*) as total")
            ->whereYear('fecha_agendada', $anioActual)
            ->groupByRaw($mesAgendadoExpression)
            ->pluck('total', 'mes');

        $finalizadosPorMes = Servicio::query()
            ->selectRaw("$mesFinalizacionExpression as mes, COUNT(*) as total")
            ->whereYear('fecha_finalizacion', $anioActual)
            ->where('estado', 'finalizado')
            ->groupByRaw($mesFinalizacionExpression)
            ->pluck('total', 'mes');

        // Servicios agendados vs finalizados por mes
        $serviciosPorMes = [];
        for ($mes = 1; $mes <= 12; $mes++) {
            $serviciosPorMes[] = [
                'mes' => $mes,
                'agendados' => (int) ($agendadosPorMes[$mes] ?? 0),
                'finalizados' => (int) ($finalizadosPorMes[$mes] ?? 0),
            ];
        }

        // Totales anuales
        $agendadosAnual = (int) $agendadosPorMes->sum();
        $finalizadosAnual = Servicio::whereYear('fecha_finalizacion', $anioActual)
            ->where('estado', 'completado')
            ->count();

        return [
            'porMes' => $serviciosPorMes,
            'agendadosAnual' => $agendadosAnual,
            'finalizadosAnual' => $finalizadosAnual,
        ];
    }

    /**
     * Obtener datos de clientes registrados
     */
    private function getClientesData()
    {
        $anioActual = Carbon::now()->year;
        $driver = DB::connection()->getDriverName();
        $mesExpression = $driver === 'sqlite'
            ? "CAST(strftime('%m', created_at) AS INTEGER)"
            : 'MONTH(created_at)';
        $anioExpression = $driver === 'sqlite'
            ? "CAST(strftime('%Y', created_at) AS INTEGER)"
            : 'YEAR(created_at)';

        // Clientes registrados por mes en el año actual usando Carbon
        $registrosPorMes = Cliente::query()
            ->selectRaw("$mesExpression as mes, COUNT(*) as total")
            ->whereYear('created_at', $anioActual)
            ->groupByRaw($mesExpression)
            ->pluck('total', 'mes');
        $clientesPorMes = array_map(
            fn (int $mes) => (int) ($registrosPorMes[$mes] ?? 0),
            range(1, 12)
        );

        // Total de clientes
        $totalClientes = Cliente::count();

        // Clientes por año
        $clientesPorAnio = Cliente::selectRaw("$anioExpression as anio, COUNT(*) as total")
            ->whereYear('created_at', '>=', Carbon::now()->subYear()->year)
            ->groupByRaw($anioExpression)
            ->orderByRaw($anioExpression)
            ->get()
            ->toArray();

        return [
            'porMes' => $clientesPorMes,
            'total' => $totalClientes,
            'porAnio' => $clientesPorAnio,
        ];
    }
}
