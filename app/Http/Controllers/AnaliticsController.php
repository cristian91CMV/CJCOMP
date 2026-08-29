<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\Servicio;
use App\Models\Cliente;
use App\Models\DetalleOrden;
use App\Models\Pedido;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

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
            'clientesData' => $clientesData
        ]);
    }

    /**
     * Obtener ventas de productos mensuales y anuales
     */
    private function getVentasProductos()
    {
        $anioActual = Carbon::now()->year;

        // Ventas mensuales del año actual
        $ventasMensuales = DB::table('detalle_orden')
            ->selectRaw('MONTH(detalle_orden.created_at) as mes, ROUND(SUM(detalle_orden.cantidad * detalle_orden.precio_unitario), 2) as total')
            ->whereRaw('YEAR(detalle_orden.created_at) = ?', [$anioActual])
            ->groupByRaw('MONTH(detalle_orden.created_at)')
            ->orderByRaw('MONTH(detalle_orden.created_at)')
            ->get()
            ->toArray();

        // Convertir a arrays para el gráfico
        $meses = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        $dataMensuales = array_fill(0, 12, 0);

        foreach ($ventasMensuales as $venta) {
            $dataMensuales[$venta->mes - 1] = $venta->total;
        }

        // Ventas anuales del último año
        $ventasAnuales = DB::table('detalle_orden')
            ->selectRaw('YEAR(detalle_orden.created_at) as anio, ROUND(SUM(detalle_orden.cantidad * detalle_orden.precio_unitario), 2) as total')
            ->whereRaw('YEAR(detalle_orden.created_at) >= ?', [Carbon::now()->subYear()->year])
            ->groupByRaw('YEAR(detalle_orden.created_at)')
            ->orderByRaw('YEAR(detalle_orden.created_at)')
            ->get()
            ->toArray();

        return [
            'meses' => $meses,
            'mensuales' => $dataMensuales,
            'anuales' => $ventasAnuales
        ];
    }

    /**
     * Obtener datos de servicios agendados y finalizados
     */
    private function getServiciosData()
    {
        $anioActual = Carbon::now()->year;
        $mesActual = Carbon::now()->month;

        // Servicios agendados vs finalizados por mes
        $serviciosPorMes = [];
        for ($mes = 1; $mes <= 12; $mes++) {
            $agendados = Servicio::whereYear('fecha_agendada', $anioActual)
                ->whereMonth('fecha_agendada', $mes)
                ->count();

            $finalizados = Servicio::whereYear('fecha_finalizacion', $anioActual)
                ->whereMonth('fecha_finalizacion', $mes)
                ->where('estado', 'finalizado')
                ->count();

            $serviciosPorMes[] = [
                'mes' => $mes,
                'agendados' => $agendados,
                'finalizados' => $finalizados
            ];
        }

        // Totales anuales
        $agendadosAnual = Servicio::whereYear('fecha_agendada', $anioActual)->count();
        $finalizadosAnual = Servicio::whereYear('fecha_finalizacion', $anioActual)
            ->where('estado', 'completado')
            ->count();

        return [
            'porMes' => $serviciosPorMes,
            'agendadosAnual' => $agendadosAnual,
            'finalizadosAnual' => $finalizadosAnual
        ];
    }

    /**
     * Obtener datos de clientes registrados
     */
    private function getClientesData()
    {
        $anioActual = Carbon::now()->year;

        // Clientes registrados por mes en el año actual usando Carbon
        $clientesPorMes = [];
        for ($mes = 1; $mes <= 12; $mes++) {
            $cantidad = Cliente::whereYear('created_at', $anioActual)
                ->whereMonth('created_at', $mes)
                ->count();
            $clientesPorMes[] = $cantidad;
        }

        // Total de clientes
        $totalClientes = Cliente::count();

        // Clientes por año
        $clientesPorAnio = Cliente::selectRaw('YEAR(created_at) as anio, COUNT(*) as total')
            ->whereYear('created_at', '>=', Carbon::now()->subYear()->year)
            ->groupByRaw('YEAR(created_at)')
            ->orderByRaw('YEAR(created_at)')
            ->get()
            ->toArray();

        return [
            'porMes' => $clientesPorMes,
            'total' => $totalClientes,
            'porAnio' => $clientesPorAnio
        ];
    }
}
