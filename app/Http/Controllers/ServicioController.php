<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Spatie\LaravelPdf\Facades\Pdf as LaravelPdf;

class ServicioController extends Controller
{
    /**
     * Mostrar el listado compartido de servicios.
     */
    public function index()
    {
        return view('admin.servicios.index');
    }

    /**
     * Mostrar formulario de creación
     */
    public function create(Request $request)
    {
        $isTechnician = $request->user()->hasRole('tecnico');
        // Obtener clientes cuyo usuario tenga el rol 'cliente' (evitar listar admins)
        $clientes = Cliente::whereHas('user', function ($q) {
            $q->whereHas('roles', function ($qr) {
                $qr->where('name', 'cliente');
            });
        })->with('user')->orderBy('nombre')->get();

        $tecnicos = $isTechnician ? collect() : User::role('tecnico')->orderBy('name')->get();
        $selectedClienteId = $request->query('cliente_id');

        return view('admin.servicios.create', compact('clientes', 'tecnicos', 'isTechnician', 'selectedClienteId'));
    }

    /**
     * Guardar nuevo servicio
     */
    public function store(Request $request)
    {
        if ($request->user()->hasRole('tecnico')) {
            $data = $request->validate([
                'nombre_servicio' => 'required|string|max:255',
                'cliente_id' => [
                    'required',
                    Rule::exists('clientes', 'id')->where(
                        fn ($query) => $query->whereIn('user_id', User::role('cliente')->select('id'))
                    ),
                ],
                'descripcion' => 'nullable|string|max:10000',
                'fecha_agendada' => $this->serviceDateRules(null, 'fecha_agendada'),
                'fecha_estimada_entrega' => [
                    ...$this->serviceDateRules(null, 'fecha_estimada_entrega', nullable: true),
                    'after_or_equal:fecha_agendada',
                ],
            ]);

            $servicio = Servicio::create([
                'nombre_servicio' => $data['nombre_servicio'],
                'cliente_id' => $data['cliente_id'],
                'tecnico_id' => $request->user()->id,
                'descripcion' => $data['descripcion'] ?? null,
                'estado' => 'pendiente',
                'fecha_agendada' => $data['fecha_agendada'],
                'fecha_estimada_entrega' => $data['fecha_estimada_entrega'] ?? null,
                'costo_servicio' => 0,
            ]);

            return redirect()->route('tecnico.servicios.show', $servicio)
                ->with('success', 'Servicio creado y asignado a tu cuenta.');
        }

        $request->validate([
            'nombre_servicio' => 'required|string|max:255',
            'cliente_id' => 'required|exists:clientes,id',
            'tecnico_id' => ['nullable', 'integer', Rule::in(User::role('tecnico')->pluck('id')->all())],
            'descripcion' => 'nullable|string',
            'estado' => 'required|in:pendiente,iniciado,en_progreso,completado,finalizado',
            'fecha_agendada' => $this->serviceDateRules(null, 'fecha_agendada'),
            'fecha_estimada_entrega' => [
                ...$this->serviceDateRules(null, 'fecha_estimada_entrega', nullable: true),
                'after_or_equal:fecha_agendada',
            ],
            'costo_servicio' => 'nullable|numeric|min:0',
        ]);

        $servicio = Servicio::create([
            'nombre_servicio' => $request->nombre_servicio,
            'cliente_id' => $request->cliente_id,
            'tecnico_id' => $request->input('tecnico_id'),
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
        $this->authorizeServiceAccess($servicio);
        $relations = [
            'cliente:id,user_id,nombre,apellido_paterno,apellido_materno',
            'tecnico:id,name',
            'evidencias',
            'historial.usuario:id,name',
        ];
        if (auth()->user()->hasRole('admin')) {
            $relations[] = 'cliente.user:id,name,email';
            $relations[] = 'tecnico:id,name,email';
        }
        $servicio->load($relations);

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
        $servicio = Servicio::withTrashed()
            ->with(['cliente.user', 'evidencias'])
            ->findOrFail($request->route('servicio'));
        $user = auth()->user();

        // Validar que el usuario sea admin o propietario del servicio (cliente)
        if ($user->hasRole('admin')) {
            // Admin puede acceder a cualquier servicio
        } elseif ($user->hasRole('tecnico')) {
            abort_unless((int) $servicio->tecnico_id === (int) $user->id, 404);
        } elseif ($user->hasRole('cliente')) {
            // Cliente solo puede acceder a sus propios servicios
            if (($servicio->cliente->user->id ?? null) !== $user->id) {
                abort(403, 'No tienes permiso para acceder a este servicio.');
            }
        } else {
            abort(403, 'No tienes permiso para generar reportes.');
        }

        if ($servicio->estado !== 'finalizado') {
            $deletedText = $servicio->trashed() ? ' (Este servicio ha sido eliminado)' : '';

            return redirect()->back()->with('error', 'El reporte solo puede generarse cuando el servicio está FINALIZADO.'.$deletedText);
        }

        $evidenciaImagenes = [];
        foreach ($servicio->evidencias as $evidencia) {
            $disk = Storage::disk($evidencia->disco ?: 'public');
            $path = 'evidencias/'.basename($evidencia->archivo_ruta);
            if (! $disk->exists($path)) {
                continue;
            }

            $mimeType = $disk->mimeType($path);
            if (! in_array($mimeType, ['image/jpeg', 'image/png'], true)) {
                continue;
            }

            $evidenciaImagenes[$evidencia->id] = 'data:'.$mimeType.';base64,'.base64_encode($disk->get($path));
        }

        return LaravelPdf::view('admin.servicios.reports.reporte_servicios', compact('servicio', 'evidenciaImagenes'))
            ->inline('servicio_'.$servicio->id.'.pdf');
    }

    /**
     * Mostrar formulario de edición
     */
    public function edit(Servicio $servicio)
    {
        $this->authorizeServiceAccess($servicio);
        $isTechnician = auth()->user()->hasRole('tecnico');
        abort_if($isTechnician && $servicio->estado === 'finalizado', 404);
        $puedeEditarCosto = ! $isTechnician || $this->createdByTechnician($servicio, auth()->user());

        $clientes = collect();
        $tecnicos = collect();
        if (! $isTechnician) {
            $clientes = Cliente::whereHas('user', function ($q) {
                $q->whereHas('roles', function ($qr) {
                    $qr->where('name', 'cliente');
                });
            })->with('user')->orderBy('nombre')->get();
            $tecnicos = User::role('tecnico')->orderBy('name')->get();
        }
        $relations = [
            'evidencias',
            'cliente:id,user_id,nombre,apellido_paterno,apellido_materno',
            'tecnico:id,name',
        ];
        if (! $isTechnician) {
            $relations[] = 'cliente.user:id,name,email';
            $relations[] = 'tecnico:id,name,email';
        }
        $servicio->load($relations);

        return view('admin.servicios.edit', compact('servicio', 'clientes', 'tecnicos', 'puedeEditarCosto'));
    }

    /**
     * Actualizar servicio existente
     */
    public function update(Request $request, Servicio $servicio)
    {
        $this->authorizeServiceAccess($servicio);

        if (auth()->user()->hasRole('tecnico')) {
            abort_if($servicio->estado === 'finalizado', 404);

            $rules = [
                'estado' => 'required|in:pendiente,iniciado,en_progreso,completado,finalizado',
                'diagnostico_tecnico' => 'nullable|string|max:10000',
                'observaciones_tecnicas' => 'nullable|string|max:10000',
                'costo_servicio' => $this->createdByTechnician($servicio, $request->user())
                    ? 'sometimes|required|numeric|min:0'
                    : 'prohibited',
            ];
            $data = $request->validate($rules);
            $estadoAnterior = $servicio->estado;
            $data['fecha_finalizacion'] = $data['estado'] === 'finalizado'
                ? ($servicio->fecha_finalizacion ?? now())
                : null;
            $servicio->update($data);

            $response = redirect()
                ->route('tecnico.servicios.show', $servicio)
                ->with('success', 'La información técnica se actualizó correctamente.');
            if ($estadoAnterior !== 'finalizado' && $servicio->estado === 'finalizado') {
                $response->with('servicio_pdf_url', route('tecnico.servicios.pdf', $servicio));
            }

            return $response;
        }

        $data = $request->validate([
            'nombre_servicio' => 'required|string|max:255',
            'cliente_id' => 'required|exists:clientes,id',
            'tecnico_id' => ['nullable', 'integer', Rule::in(User::role('tecnico')->pluck('id')->all())],
            'descripcion' => 'nullable|string',
            'estado' => 'required|in:pendiente,iniciado,en_progreso,completado,finalizado',
            'fecha_agendada' => $this->serviceDateRules($servicio, 'fecha_agendada'),
            'fecha_estimada_entrega' => [
                ...$this->serviceDateRules($servicio, 'fecha_estimada_entrega', nullable: true),
                'after_or_equal:fecha_agendada',
            ],
            'costo_servicio' => 'nullable|numeric|min:0',
        ]);

        // Registrar fecha de finalización si aplica
        $oldEstado = $servicio->estado;
        if ($data['estado'] === 'finalizado' && $oldEstado !== 'finalizado') {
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
        $servicio->saveQuietly();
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
            'fecha_agendada' => $this->serviceDateRules(null, 'fecha_agendada'),
            'fecha_estimada_entrega' => [
                ...$this->serviceDateRules(null, 'fecha_estimada_entrega', nullable: true),
                'after_or_equal:fecha_agendada',
            ],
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
        $servicios = collect();
        if ($clienteId) {
            $servicios = Servicio::withTrashed()
                ->where('cliente_id', $clienteId)
                ->with([
                    'evidencias',
                    'historial.usuario',
                ])
                ->orderByDesc('id')
                ->get();
        }

        $resumen = [
            'total' => $servicios->count(),
            'enCurso' => $servicios->whereIn('estado', ['pendiente', 'iniciado', 'en_progreso'])->count(),
            'finalizados' => $servicios->whereIn('estado', ['completado', 'finalizado'])->count(),
        ];

        return view('publico.servicios.mine', compact('servicios', 'resumen'));
    }

    /**
     * Mostrar servicio al cliente propietario (solo lectura)
     */
    public function publicShow($id)
    {
        $user = auth()->user();
        $servicio = Servicio::withTrashed()
            ->with(['evidencias', 'cliente.user', 'historial.usuario'])
            ->findOrFail($id);
        if (! $user || ($servicio->cliente->user->id ?? null) !== $user->id) {
            abort(403);
        }

        return view('publico.servicios.show', compact('servicio'));
    }

    private function authorizeServiceAccess(Servicio $servicio): void
    {
        $user = auth()->user();
        abort_unless(
            $user->hasRole('admin')
                || ($user->hasRole('tecnico') && (int) $servicio->tecnico_id === (int) $user->id),
            404
        );
    }

    private function createdByTechnician(Servicio $servicio, User $technician): bool
    {
        return $servicio->historial()
            ->where('evento', 'servicio_creado')
            ->where('usuario_id', $technician->id)
            ->exists();
    }

    private function serviceDateRules(?Servicio $servicio, string $field, bool $nullable = false): array
    {
        $maxDate = today()->addYear()->toDateString();
        $currentDate = $servicio?->getAttribute($field)?->toDateString();

        return [
            'bail',
            $nullable ? 'nullable' : 'required',
            'date',
            'before_or_equal:'.$maxDate,
            function (string $attribute, mixed $value, \Closure $fail) use ($currentDate): void {
                $submittedDate = \Illuminate\Support\Carbon::parse($value)->toDateString();
                if ($submittedDate < today()->toDateString() && $submittedDate !== $currentDate) {
                    $fail('No se permiten fechas pasadas, excepto conservar sin cambios la fecha histórica registrada.');
                }
            },
        ];
    }
}
