<?php

namespace App\Http\Controllers;

use App\Models\Evidencia;
use App\Models\Servicio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class EvidenciaController extends Controller
{
    public function create(Servicio $servicio)
    {
        $this->authorizeServiceManagement($servicio);
        $servicio->load('cliente.user');

        return view('admin.evidencias.create', compact('servicio'));
    }

    public function store(Request $request, Servicio $servicio)
    {
        $this->authorizeServiceManagement($servicio);
        $data = $request->validate([
            'imagen' => 'required|image|mimes:jpg,jpeg,png|max:2048',
            'descripcion_progreso' => 'nullable|string|max:500',
        ]);

        $file = $request->file('imagen');
        $filename = Str::uuid().'.'.$file->getClientOriginalExtension();
        $path = $file->storeAs('evidencias', $filename, 'local');
        if ($path === false) {
            throw new RuntimeException('No se pudo guardar el archivo de evidencia.');
        }

        try {
            $evidencia = DB::transaction(fn () => $servicio->evidencias()->create([
                'archivo_ruta' => $filename,
                'descripcion_progreso' => $data['descripcion_progreso'] ?? null,
                'usuario_id' => $request->user()->id,
                'disco' => 'local',
            ]));
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'evidencia' => $evidencia,
                'url' => $evidencia->url,
                'redirect' => $this->serviceUrl($servicio),
            ]);
        }

        return redirect($this->serviceUrl($servicio))
            ->with('success', 'Evidencia agregada correctamente.');
    }

    public function edit(Evidencia $evidencia)
    {
        $servicio = $evidencia->servicio;
        abort_unless($servicio, 404);
        $this->authorizeServiceManagement($servicio);
        $evidencia->load('servicio.cliente.user');

        return view('admin.evidencias.edit', compact('evidencia'));
    }

    public function update(Request $request, Evidencia $evidencia)
    {
        $servicio = $evidencia->servicio;
        abort_unless($servicio, 404);
        $this->authorizeServiceManagement($servicio);
        $data = $request->validate([
            'descripcion_progreso' => 'nullable|string|max:500',
            'imagen' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $oldDisk = $evidencia->disco ?: 'public';
        $oldPath = 'evidencias/'.basename($evidencia->archivo_ruta);
        $newPath = null;
        if ($request->hasFile('imagen')) {
            $file = $request->file('imagen');
            $filename = Str::uuid().'.'.$file->getClientOriginalExtension();
            $newPath = $file->storeAs('evidencias', $filename, 'local');
            if ($newPath === false) {
                throw new RuntimeException('No se pudo guardar el archivo de evidencia.');
            }
            $data['archivo_ruta'] = $filename;
            $data['disco'] = 'local';
        }

        try {
            $evidencia->update([
                'descripcion_progreso' => $data['descripcion_progreso'] ?? null,
                'usuario_id' => $request->user()->id,
                ...array_intersect_key($data, array_flip(['archivo_ruta', 'disco'])),
            ]);
        } catch (\Throwable $exception) {
            if ($newPath !== null) {
                Storage::disk('local')->delete($newPath);
            }
            throw $exception;
        }

        if ($newPath !== null && Storage::disk($oldDisk)->exists($oldPath)) {
            if (! Storage::disk($oldDisk)->delete($oldPath)) {
                throw new RuntimeException('La evidencia fue actualizada, pero no se pudo retirar el archivo anterior.');
            }
        }

        return redirect($this->serviceUrl($servicio))
            ->with('success', 'Evidencia actualizada correctamente.');
    }

    public function destroy(Request $request, Evidencia $evidencia)
    {
        $servicio = $evidencia->servicio;
        abort_unless($servicio, 404);
        $this->authorizeServiceManagement($servicio);
        $disk = Storage::disk($evidencia->disco ?: 'public');
        $path = 'evidencias/'.basename($evidencia->archivo_ruta);

        if ($disk->exists($path) && ! $disk->delete($path)) {
            throw new RuntimeException('No se pudo eliminar el archivo de evidencia.');
        }

        $evidencia->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true]);
        }

        return redirect()->back()->with('success', 'Evidencia eliminada correctamente.');
    }

    public function file(Evidencia $evidencia)
    {
        $servicio = $evidencia->servicio;
        abort_unless($servicio, 404);
        $user = auth()->user();
        $authorized = $user->hasRole('admin')
            || ($user->hasRole('tecnico') && (int) $servicio->tecnico_id === (int) $user->id)
            || ($user->hasRole('cliente') && (int) ($servicio->cliente?->user_id ?? 0) === (int) $user->id);

        abort_unless($authorized, 404);

        $disk = Storage::disk($evidencia->disco ?: 'public');
        $path = 'evidencias/'.basename($evidencia->archivo_ruta);
        abort_unless($disk->exists($path), 404);
        abort_unless(in_array($disk->mimeType($path), ['image/jpeg', 'image/png'], true), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function authorizeServiceManagement(Servicio $servicio): void
    {
        $user = auth()->user();
        abort_unless(
            $user->hasRole('admin')
                || ($user->hasRole('tecnico') && (int) $servicio->tecnico_id === (int) $user->id),
            404
        );
        abort_if($user->hasRole('tecnico') && $servicio->estado === 'finalizado', 404);
    }

    private function serviceUrl(Servicio $servicio): string
    {
        return auth()->user()->hasRole('tecnico')
            ? route('tecnico.servicios.show', $servicio)
            : route('admin.servicios.edit', $servicio);
    }
}
