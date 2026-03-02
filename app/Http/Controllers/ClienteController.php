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

        $clientes = User::role('cliente')
            ->with('cliente')
            ->withCount('servicios')
            ->orderBy('id', 'desc')
            ->get();

        return view('admin.clientes.index', compact('clientes'));
    }

    /**
     * Mostrar formulario de creación
     */
    public function create()
    {
        return view('admin.clientes.create');
    }

    /**
     * Guardar nuevo cliente
     */
    public function store(Request $request)
    {

        $avatarName = null;
        if ($request->hasFile('imagen')) {
            $file = $request->file('imagen');
            $avatarName = Str::uuid() . '.' . $file->getClientOriginalExtension();
            $file->storeAs('perfiles/clientes', $avatarName, 'public');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'usuario' => 'nullable|string|max:255|unique:clientes,usuario',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'nombre' => 'required|string|max:255',
            'apellido_paterno' => 'required|string|max:255',
            'apellido_materno' => 'nullable|string|max:255',
            'ci_nit' => 'nullable|string|min:8|max:15|unique:clientes,ci_nit',
            'expedido' => 'nullable|in:LP,SC,CB,OR,PT,CH,TJ,BE,PA,EXT',
            'telefono' => 'nullable|string|max:20',
            'direccion' => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();

        try {

            $user = User::create([
                'name'     => $request->name,
                'email'    => $request->email,
                'password' => Hash::make($request->password),
                'avatar'   => $avatarName,
            ]);

            $user->assignRole('cliente');

            Cliente::create([
                'user_id' => $user->id,
                'usuario' => $request->input('usuario', $request->name),
                'nombre' => $request->nombre,
                'apellido_paterno' => $request->apellido_paterno,
                'apellido_materno' => $request->apellido_materno,
                'ci_nit' => $request->ci_nit,
                'expedido' => $request->expedido,
                'telefono' => $request->telefono,
                'direccion' => $request->direccion,
            ]);
            DB::commit();

            return redirect()->route('admin.clientes.index')
                ->with('success', 'Cliente creado correctamente');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Error al crear cliente: ' . $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Mostrar detalle del cliente
     */
    public function show(User $cliente)
    {
        // Cargar relación cliente, sus pedidos y servicios del usuario
        $cliente->load('cliente.pedidos', 'servicios');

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
                'nullable',
                'string',
                'max:255',
                Rule::unique('clientes', 'usuario')->ignore($cliente->cliente?->id),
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
        ]);

        DB::beginTransaction();

        try {
            // Actualizar usuario
            $userData = [
                'name' => $request->name,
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
                    'usuario' => $request->input('usuario', $request->name),
                    'nombre' => $request->nombre,
                    'apellido_paterno' => $request->apellido_paterno,
                    'apellido_materno' => $request->apellido_materno,
                    'ci_nit' => $request->ci_nit,
                    'expedido' => $request->expedido,
                    'telefono' => $request->telefono,
                    'direccion' => $request->direccion,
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
