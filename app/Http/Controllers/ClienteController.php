<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\User;
use App\Models\Servicio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\LaravelPdf\Facades\Pdf as LaravelPdf;

class ClienteController extends Controller
{
    /**
     * Mostrar listado de clientes
     */
    public function index()
    {
        return view('admin.clientes.index');
    }

    /**
     * Mostrar formulario de creación
     */
    public function create(Request $request)
    {
        $isTechnician = $request->user()->hasRole('tecnico');
        $context = $isTechnician ? $request->query('context', 'venta') : null;

        if ($isTechnician && ! in_array($context, ['venta', 'servicio'], true)) {
            abort(404);
        }

        return view('admin.clientes.create', compact('isTechnician', 'context'));
    }

    /**
     * Guardar nuevo cliente
     */
    public function store(Request $request)
    {
        if ($request->user()->hasRole('tecnico')) {
            return $this->storeForTechnician($request);
        }

        $avatarName = null;
        if ($request->hasFile('imagen')) {
            $file = $request->file('imagen');
            $avatarName = Str::uuid() . '.' . $file->getClientOriginalExtension();
            $file->storeAs('perfiles/clientes', $avatarName, 'public');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'usuario' => 'required|string|max:255|unique:users,username',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'nombre' => 'required|string|max:255',
            'apellido_paterno' => 'required|string|max:255',
            'apellido_materno' => 'nullable|string|max:255',
            'ci_nit' => 'nullable|string|min:8|max:15|unique:clientes,ci_nit',
            'expedido' => 'nullable|in:LP,SC,CB,OR,PT,CH,TJ,BE,PA,EXT',
            'telefono' => 'nullable|string|max:20',
            'direccion' => 'nullable|string|max:500',
            'razon_social' => 'nullable|string|max:255',
            'nit' => 'nullable|string|max:30',
        ]);

        DB::beginTransaction();

        try {

            $user = User::create([
                'name'     => $request->name,
                'username' => $request->usuario,
                'email'    => $request->email,
                'password' => Hash::make($request->password),
                'avatar'   => $avatarName,
            ]);

            $user->assignRole('cliente');

            Cliente::create([
                'user_id' => $user->id,
                'nombre' => $request->nombre,
                'apellido_paterno' => $request->apellido_paterno,
                'apellido_materno' => $request->apellido_materno,
                'ci_nit' => $request->ci_nit,
                'expedido' => $request->expedido,
                'telefono' => $request->telefono,
                'direccion' => $request->direccion,
            ]);
            if ($request->filled('razon_social') || $request->filled('nit')) {
                $user->cliente->datosFiscales()->create([
                    'razon_social' => $request->razon_social,
                    'nit' => $request->nit,
                ]);
            }
            DB::commit();

            return redirect()->route('admin.clientes.index')
                ->with('success', 'Cliente creado correctamente');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Error al crear cliente: ' . $e->getMessage()])
                ->withInput();
        }
    }

    private function storeForTechnician(Request $request)
    {
        $data = $request->validate([
            'context' => 'required|in:venta,servicio',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'nombre' => 'required|string|max:255',
            'apellido_paterno' => 'required|string|max:255',
            'apellido_materno' => 'nullable|string|max:255',
            'ci_nit' => ['nullable', 'string', 'min:8', 'max:15', Rule::unique('clientes', 'ci_nit')],
            'expedido' => 'nullable|in:LP,SC,CB,OR,PT,CH,TJ,BE,PA,EXT',
            'telefono' => 'nullable|string|max:20',
            'direccion' => 'nullable|string|max:500',
            'razon_social' => 'nullable|string|max:255',
            'nit' => 'nullable|string|max:30',
        ]);

        $baseUsername = Str::slug(Str::before($data['email'], '@')) ?: 'cliente';
        $username = $baseUsername;
        while (User::where('username', $username)->exists()) {
            $username = $baseUsername.'-'.Str::lower(Str::random(6));
        }

        $temporaryPassword = Str::random(24);
        $cliente = DB::transaction(function () use ($data, $username, $temporaryPassword) {
            $user = User::create([
                'name' => $data['name'],
                'username' => $username,
                'email' => $data['email'],
                'password' => Hash::make($temporaryPassword),
            ]);
            $user->assignRole('cliente');

            $cliente = Cliente::create([
                'user_id' => $user->id,
                'nombre' => $data['nombre'],
                'apellido_paterno' => $data['apellido_paterno'],
                'apellido_materno' => $data['apellido_materno'] ?? null,
                'ci_nit' => $data['ci_nit'] ?? null,
                'expedido' => $data['expedido'] ?? null,
                'telefono' => $data['telefono'] ?? null,
                'direccion' => $data['direccion'] ?? null,
            ]);

            if (! empty($data['razon_social']) || ! empty($data['nit'])) {
                $cliente->datosFiscales()->create([
                    'razon_social' => $data['razon_social'] ?? null,
                    'nit' => $data['nit'] ?? null,
                ]);
            }

            return $cliente;
        });

        $destination = $data['context'] === 'servicio'
            ? route('tecnico.servicios.create', ['cliente_id' => $cliente->id])
            : route('tecnico.ventas.create', ['cliente_id' => $cliente->id]);

        return redirect($destination)
            ->with('success', 'Cliente registrado. Comparte las credenciales temporales de forma segura.')
            ->with('generated_credentials', [
                'email' => $data['email'],
                'password' => $temporaryPassword,
            ]);
    }

    /**
     * Mostrar detalle del cliente
     */
    public function show(User $cliente)
    {
        $cliente->load([
            'cliente' => fn ($query) => $query->withCount('pedidos'),
        ])->loadCount('servicios');

        return view('admin.clientes.show', compact('cliente'));
    }

    /**
     * Mostrar formulario de edición
     */
    public function edit(User $cliente)
    {
        $cliente->load('cliente');

        return view('admin.clientes.edit', compact('cliente'));
    }

    /**
     * Actualizar cliente
     */
    public function update(Request $request, User $cliente)
    {

        $request->validate([
            'name' => 'required|string|max:255',
            'usuario' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users', 'username')->ignore($cliente->id),
            ],
            'imagen' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'email' => 'required|email|unique:users,email,' . $cliente->id,
            'password' => 'nullable|string|min:8|confirmed',
            'nombre' => 'required|string|max:255',
            'apellido_paterno' => 'required|string|max:255',
            'apellido_materno' => 'nullable|string|max:255',
            'ci_nit' => [
                'nullable',
                'string',
                'max:15',
                Rule::unique('clientes', 'ci_nit')->ignore($cliente->cliente?->id),
            ],
            'expedido' => 'nullable|in:LP,SC,CB,OR,PT,CH,TJ,BE,PA,EXT',
            'telefono' => 'nullable|string|max:20',
            'direccion' => 'nullable|string|max:500',
            'razon_social' => 'nullable|string|max:255',
            'nit' => 'nullable|string|max:30',
        ]);

        DB::beginTransaction();

        try {
            // Actualizar usuario
            $userData = [
                'name' => $request->name,
                'username' => $request->usuario,
                'avatar' => $cliente->avatar,
                'email' => $request->email,
            ];

            if ($request->hasFile('imagen')) {
                $file = $request->file('imagen');
                $avatarName = Str::uuid() . '.' . $file->getClientOriginalExtension();
                $file->storeAs('perfiles/clientes', $avatarName, 'public');
                $userData['avatar'] = $avatarName;
            }

            if ($request->filled('password')) {
                $userData['password'] = Hash::make($request->password);
            }

            $cliente->update($userData);

            // Actualizar o crear información de cliente
            $cliente->cliente()->updateOrCreate(
                ['user_id' => $cliente->id],
                [
                    'nombre' => $request->nombre,
                    'apellido_paterno' => $request->apellido_paterno,
                    'apellido_materno' => $request->apellido_materno,
                    'ci_nit' => $request->ci_nit,
                    'expedido' => $request->expedido,
                    'telefono' => $request->telefono,
                    'direccion' => $request->direccion,
                ]
            );
            $cliente->cliente->datosFiscales()->updateOrCreate(
                ['cliente_id' => $cliente->cliente->id],
                [
                    'razon_social' => $request->razon_social,
                    'nit' => $request->nit,
                ]
            );

            DB::commit();

            return redirect()->route('admin.clientes.index')
                ->with('success', 'Cliente actualizado correctamente');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Error al actualizar cliente: ' . $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Eliminar cliente
     */
    public function destroy(User $cliente)
    {
        try {
            // Verificar si tiene servicios activos
            $serviciosActivos = $cliente->servicios()
                ->whereIn('estado', ['pendiente', 'iniciado', 'en_progreso'])
                ->count();

            if ($serviciosActivos > 0) {
                return back()->withErrors(['error' => 'No se puede eliminar el cliente porque tiene servicios activos']);
            }

            $cliente->delete();

            return redirect()->route('admin.clientes.index')
                ->with('success', 'Cliente eliminado correctamente');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Error al eliminar cliente: ' . $e->getMessage()]);
        }
    }
}
