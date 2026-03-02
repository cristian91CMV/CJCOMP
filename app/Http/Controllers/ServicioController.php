<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Servicio;
use App\Models\User;
use App\Models\Cliente;
use App\Models\Evidencia;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Spatie\LaravelPdf\Facades\Pdf as LaravelPdf;


class ServicioController extends Controller
{
    /**
     * Mostrar listado de servicios (solo para admin)
     */
    public function index()
    {
        // Cargar servicios con relación de cliente y su usuario
        $servicios = Servicio::with('cliente.user')->orderBy('id', 'desc')->get();

        return view('admin.servicios.index', compact('servicios'));
    }

    /**
     * Mostrar formulario de creación
     */
    public function create()
    {
        // Obtener clientes cuyo usuario tenga el rol 'cliente' (evitar listar admins)
        $clientes = Cliente::whereHas('user', function ($q) {
            $q->whereHas('roles', function ($qr) {
                $qr->where('name', 'cliente');
            });
        })->with('user')->orderBy('nombre')->get();

        return view('admin.servicios.create', compact('clientes'));
    }

    /**
     * Guardar nuevo servicio
     */
    public function store(Request $request)
    {
        $request->validate([
            'nombre_servicio' => 'required|string|max:255',
            'cliente_id' => 'required|exists:clientes,id',
            'descripcion' => 'nullable|string',
            'estado' => 'required|in:pendiente,iniciado,en_progreso,completado,finalizado',
            'fecha_agendada' => 'required|date',
            'fecha_estimada_entrega' => 'nullable|date|after_or_equal:fecha_agendada',
            'costo_servicio' => 'nullable|numeric|min:0',
        ]);

        $servicio = Servicio::create([
            'nombre_servicio' => $request->nombre_servicio,
            'cliente_id' => $request->cliente_id,
            'descripcion' => $request->descripcion,
            'estado' => $request->estado ?? 'pendiente',
            'fecha_agendada' => $request->fecha_agendada,
            'fecha_estimada_entrega' => $request->fecha_estimada_entrega,
            'costo_servicio' => $request->costo_servicio ?? 0,
        ]);

        return redirect()->route('admin.servicios.index')
            ->with('success', 'Servicio agendado correctamente.');
    }

    /**
     * Mostrar detalle del servicio
     */
    public function show(Servicio $servicio)
    {
        $servicio->load('cliente.user', 'evidencias');

        return view('admin.servicios.show', compact('servicio'));
    }


    /**
     * Generar PDF del servicio (solo cuando esté finalizado)
     * Admin: puede generar desde cualquier servicio
     * Cliente: solo puede generar de sus propios servicios
     */
    public function pdf(Request $request)
    {
        // Obtener el servicio incluyendo los eliminados (soft deleted)
        $servicio = Servicio::withTrashed()->findOrFail($request->route('servicio'));
        $user = auth()->user();

        // Validar que el usuario sea admin o propietario del servicio (cliente)
        if ($user->hasRole('admin')) {
            // Admin puede acceder a cualquier servicio
        } elseif ($user->hasRole('cliente')) {
            // Cliente solo puede acceder a sus propios servicios
            if ($servicio->cliente->user->id !== $user->id) {
                abort(403, 'No tienes permiso para acceder a este servicio.');
            }
        } else {
            abort(403, 'No tienes permiso para generar reportes.');
        }

        if ($servicio->estado !== 'finalizado') {
            $deletedText = $servicio->trashed() ? ' (Este servicio ha sido eliminado)' : '';
            return redirect()->back()->with('error', 'El reporte solo puede generarse cuando el servicio está FINALIZADO.' . $deletedText);
        }

        return LaravelPdf::view('admin.servicios.reports.reporte_servicios', compact('servicio'))
            ->inline('servicio_' . $servicio->id . '.pdf');
    }

    /**
     * Mostrar formulario de edición
     */
    public function edit(Servicio $servicio)
    {
        $clientes = Cliente::whereHas('user', function ($q) {
            $q->whereHas('roles', function ($qr) {
                $qr->where('name', 'cliente');
            });
        })->with('user')->orderBy('nombre')->get();
        $servicio->load('evidencias', 'cliente.user');

        return view('admin.servicios.edit', compact('servicio', 'clientes'));
    }

    /**
     * Actualizar servicio existente
     */
    public function update(Request $request, Servicio $servicio)
    {
        $request->validate([
            'nombre_servicio' => 'required|string|max:255',
            'cliente_id' => 'required|exists:clientes,id',
            'descripcion' => 'nullable|string',
            'estado' => 'required|in:pendiente,iniciado,en_progreso,completado,finalizado',
            'fecha_agendada' => 'required|date',
            'fecha_estimada_entrega' => 'nullable|date|after_or_equal:fecha_agendada',
            'costo_servicio' => 'nullable|numeric|min:0',
        ]);

        // Preparar datos a actualizar
        $data = [
            'nombre_servicio' => $request->nombre_servicio,
            'cliente_id' => $request->cliente_id,
            'descripcion' => $request->descripcion,
            'estado' => $request->estado,
            'fecha_agendada' => $request->fecha_agendada,
            'fecha_estimada_entrega' => $request->fecha_estimada_entrega,
            'costo_servicio' => $request->costo_servicio ?? 0,
        ];

        // Registrar fecha de finalización si aplica
        $oldEstado = $servicio->estado;
        if ($request->estado === 'finalizado' && $oldEstado !== 'finalizado') {
            $data['fecha_finalizacion'] = now();
        }

        // Actualizar servicio
        $servicio->update($data);

        return redirect()->route('admin.servicios.index')
            ->with('success', 'Servicio actualizado correctamente');
    }

    /**
     * Eliminar servicio
     */
    public function destroy(Servicio $servicio)
    {
        // Soft delete: registrar quién lo borró (admin) y no eliminar evidencias para que el cliente siga viéndolo
        $servicio->deleted_by_admin_id = auth()->id();
        $servicio->save();
        $servicio->delete();

        return redirect()->route('admin.servicios.index')
            ->with('success', 'Servicio archivado correctamente (soft delete).');
    }

    /**
     * Mostrar formulario público para agendar servicio (cliente autenticado)
     */
    public function publicCreate()
    {
        return view('publico.servicios.create');
    }

    /**
     * Guardar servicio desde formulario público (cliente autenticado)
     */
    public function publicStore(Request $request)
    {
        $request->validate([
            'nombre_servicio' => 'required|string|max:255',
            'descripcion' => 'nullable|string',
            'fecha_agendada' => 'required|date',
            'fecha_estimada_entrega' => 'nullable|date|after_or_equal:fecha_agendada',
            'costo_servicio' => 'nullable|numeric|min:0',
        ]);

        $user = auth()->user();
        $cliente = $user->cliente;

        $servicio = Servicio::create([
            'nombre_servicio' => $request->nombre_servicio,
            'cliente_id' => $cliente->id,
            'descripcion' => $request->descripcion,
            'estado' => 'pendiente',
            'fecha_agendada' => $request->fecha_agendada,
            'fecha_estimada_entrega' => $request->fecha_estimada_entrega,
            'costo_servicio' => $request->costo_servicio ?? 0,
        ]);

        return redirect()->route('public.servicios.mine')
            ->with('success', 'Servicio agendado correctamente.');
    }

    /**
     * Listar servicios del cliente autenticado
     */
    public function myServices()
    {
        $user = auth()->user();
        $clienteId = $user->cliente->id ?? null;
        $servicios = [];
        if ($clienteId) {
            $servicios = Servicio::withTrashed()->where('cliente_id', $clienteId)->with('evidencias')->orderBy('id', 'desc')->get();
        }
        return view('publico.servicios.mine', compact('servicios'));
    }

    /**
     * Mostrar servicio al cliente propietario (solo lectura)
     */
    public function publicShow($id)
    {
        $user = auth()->user();
        $servicio = Servicio::withTrashed()->with('evidencias', 'cliente.user')->findOrFail($id);
        if (!$user || ($servicio->cliente->user->id ?? null) !== $user->id) {
            abort(403);
        }

        return view('publico.servicios.show', compact('servicio'));
    }
}
