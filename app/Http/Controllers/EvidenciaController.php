<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Servicio;
use App\Models\Evidencia;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class EvidenciaController extends Controller
{
    /**
     * Mostrar formulario para crear evidencia (servicio dado)
     */
    public function create(Servicio $servicio)
    {
        $servicio->load('cliente.user');
        return view('admin.evidencias.create', compact('servicio'));
    }

    /**
     * Guardar nueva evidencia (soporta envío AJAX desde servicios.js)
     */
    public function store(Request $request, Servicio $servicio)
    {
        $request->validate([
            'imagen' => 'required|image|mimes:jpg,jpeg,png|max:2048',
            'descripcion_progreso' => 'nullable|string|max:500',
        ]);

        $file = $request->file('imagen');
        $nombreArchivo = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $file->storeAs('evidencias', $nombreArchivo, 'public');

        $evidencia = $servicio->evidencias()->create([
            'archivo_ruta' => $nombreArchivo,
            'descripcion_progreso' => $request->descripcion_progreso,
        ]);

        // Respuesta JSON para peticiones AJAX (ej. desde servicios/show o create)
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'evidencia' => $evidencia,
                'url' => asset('storage/evidencias/' . $nombreArchivo),
            ]);
        }

        return redirect()
            ->route('admin.servicios.edit', $servicio)
            ->with('success', 'Evidencia agregada correctamente');
    }

    /**
     * Mostrar formulario de edición de evidencia
     */
    public function edit(Evidencia $evidencia)
    {
        $evidencia->load('servicio.cliente.user');
        return view('admin.evidencias.edit', compact('evidencia'));
    }

    /**
     * Actualizar evidencia existente
     */
    public function update(Request $request, Evidencia $evidencia)
    {
        $request->validate([
            'descripcion_progreso' => 'nullable|string|max:500',
            'imagen' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $data = ['descripcion_progreso' => $request->descripcion_progreso];

        if ($request->hasFile('imagen')) {
            if ($evidencia->archivo_ruta) {
                Storage::disk('public')->delete('evidencias/' . $evidencia->archivo_ruta);
            }
            $file = $request->file('imagen');
            $nombreArchivo = Str::uuid() . '.' . $file->getClientOriginalExtension();
            $file->storeAs('evidencias', $nombreArchivo, 'public');
            $data['archivo_ruta'] = $nombreArchivo;
        }

        $evidencia->update($data);

        return redirect()
            ->route('admin.servicios.edit', $evidencia->servicio_id)
            ->with('success', 'Evidencia actualizada correctamente');
    }

    /**
     * Eliminar evidencia (soporta respuesta JSON para AJAX)
     */
    public function destroy(Request $request, Evidencia $evidencia)
    {
        if ($evidencia->archivo_ruta) {
            Storage::disk('public')->delete('evidencias/' . $evidencia->archivo_ruta);
        }
        $evidencia->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true]);
        }

        return redirect()
            ->back()
            ->with('success', 'Evidencia eliminada correctamente');
    }
}
