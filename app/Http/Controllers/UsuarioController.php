<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Cliente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;


class UsuarioController extends Controller
{
    /**
     * Mostrar listado de usuarios (admins principalmente)
     */
    public function index()
    {
        $usuarios = User::with('roles')
            ->where('id', '!=', auth()->id())
            ->whereHas('roles', function ($query) {
                $query->where('name', 'admin');
            })
            ->orderBy('id', 'desc')
            ->get();

        $roles = Role::all();

        return view('admin.usuarios.index', compact('usuarios', 'roles'));
    }

    /**
     * Mostrar formulario de creación
     */
    public function create()
    {
        $roles = Role::all();
        $clientes = Cliente::with('user')->orderBy('id', 'desc')->get();

        return view('admin.usuarios.create', compact('roles', 'clientes'));
    }

    /**
     * Guardar nuevo usuario
     */
    public function store(Request $request)
    {
        $tipo = $request->input('tipo_usuario', 'nuevo');

        if ($tipo === 'cliente') {
            // Opción 2: Asignar rol a cliente existente
            $request->validate([
                'cliente_id' => 'required|exists:clientes,id',
                'rol' => 'nullable|exists:roles,name',
            ]);

            try {
                $cliente = Cliente::findOrFail($request->cliente_id);
                $user = $cliente->user;

                if ($request->filled('rol')) {
                    $user->syncRoles([$request->rol]);
                    $mensaje = 'Rol asignado al cliente correctamente';
                } else {
                    $mensaje = 'Cliente sindicado correctamente';
                }

                return redirect()->route('admin.usuarios.index')
                    ->with('success', $mensaje);
            } catch (\Exception $e) {
                return back()->withErrors(['error' => 'Error al asignar rol: ' . $e->getMessage()])
                    ->withInput();
            }
        } else {
            // Opción 1: Crear nuevo usuario
            $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'password' => 'required|string|min:8|confirmed',
                'rol' => 'required|exists:roles,name',
            ]);

            try {
                // Dividir nombre completo en partes
                $nameParts = $this->splitFullName($request->name);
                $primerNombre = explode(' ', $nameParts['nombre'])[0];

                $user = User::create([
                    'name' => $primerNombre,
                    'email' => $request->email,
                    'password' => Hash::make($request->password),
                ]);

                $user->assignRole($request->rol);

                // Crear registro en clientes con nombre dividido
                Cliente::create([
                    'user_id' => $user->id,
                    'usuario' => $primerNombre,
                    'nombre' => $nameParts['nombre'],
                    'apellido_paterno' => $nameParts['apellido_paterno'],
                    'apellido_materno' => $nameParts['apellido_materno'],
                    'ci_nit' => null,
                    'expedido' => null,
                    'telefono' => null,
                    'direccion' => null
                ]);

                return redirect()->route('admin.usuarios.index')
                    ->with('success', 'Usuario creado correctamente');
            } catch (\Exception $e) {
                return back()->withErrors(['error' => 'Error al crear usuario: ' . $e->getMessage()])
                    ->withInput();
            }
        }
    }

    /**
     * Mostrar detalle del usuario
     */
    public function show(User $usuario)
    {
        $usuario->load('roles');

        return view('admin.usuarios.show', compact('usuario'));
    }

    /**
     * Mostrar formulario de edición
     */
    public function edit(User $usuario)
    {
        $roles = Role::all();
        $usuario->load('roles');

        return view('admin.usuarios.edit', compact('usuario', 'roles'));
    }

    /**
     * Actualizar usuario
     */
    public function update(Request $request, User $usuario)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $usuario->id,
            'password' => 'nullable|string|min:8|confirmed',
            'rol' => 'required|exists:roles,name',
        ]);

        try {
            // Dividir nombre completo en partes
            $nameParts = $this->splitFullName($request->name);
            $primerNombre = explode(' ', $nameParts['nombre'])[0];

            $userData = [
                'name' => $primerNombre,
                'email' => $request->email,
            ];

            if ($request->filled('password')) {
                $userData['password'] = Hash::make($request->password);
            }

            $usuario->update($userData);

            // Actualizar rol
            $usuario->syncRoles([$request->rol]);

            // Sincronizar nombre en tabla clientes
            $usuario->cliente()->updateOrCreate(
                ['user_id' => $usuario->id],
                [
                    'usuario' => $primerNombre,
                    'nombre' => $nameParts['nombre'],
                    'apellido_paterno' => $nameParts['apellido_paterno'],
                    'apellido_materno' => $nameParts['apellido_materno'],
                ]
            );

            return redirect()->route('admin.usuarios.index')
                ->with('success', 'Usuario actualizado correctamente');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Error al actualizar usuario: ' . $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Eliminar usuario
     */
    public function destroy(User $usuario)
    {
        // Prevenir que se elimine a sí mismo
        if ($usuario->id === auth()->id()) {
            return back()->withErrors(['error' => 'No puedes eliminarte a ti mismo']);
        }

        try {
            $usuario->delete();

            return redirect()->route('admin.usuarios.index')
                ->with('success', 'Usuario eliminado correctamente');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Error al eliminar usuario: ' . $e->getMessage()]);
        }
    }

    /**
     * Cambiar rol de usuario rápidamente (PATCH)
     */
    public function changeRole(Request $request, User $usuario)
    {
        if ($usuario->id === auth()->id()) {
            return response()->json(['error' => 'No puedes cambiar tu propio rol'], 403);
        }

        $request->validate([
            'rol' => 'required|exists:roles,name',
        ]);

        try {
            $usuario->syncRoles([$request->rol]);

            // Sincronizar nombre en tabla clientes
            $nameParts = $this->splitFullName($usuario->name);
            $usuario->cliente()->updateOrCreate(
                ['user_id' => $usuario->id],
                [
                    'usuario' => $usuario->name,
                    'nombre' => $nameParts['nombre'],
                    'apellido_paterno' => $nameParts['apellido_paterno'],
                    'apellido_materno' => $nameParts['apellido_materno'],
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'Rol actualizado correctamente',
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al cambiar rol: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Dividir nombre completo en nombre, apellido paterno y materno
     */
    private function splitFullName(string $fullName): array
    {
        $parts = preg_split('/\s+/', trim($fullName));
        $count = count($parts);

        if ($count === 1) {
            return [
                'nombre' => $parts[0],
                'apellido_paterno' => '',
                'apellido_materno' => null,
            ];
        } elseif ($count === 2) {
            return [
                'nombre' => $parts[0],
                'apellido_paterno' => $parts[1],
                'apellido_materno' => null,
            ];
        } elseif ($count === 3) {
            return [
                'nombre' => $parts[0] . ' ' . $parts[1],
                'apellido_paterno' => $parts[2],
                'apellido_materno' => null,
            ];
        } else {
            $apellidoMaterno = array_pop($parts);
            $apellidoPaterno = array_pop($parts);
            $nombre = implode(' ', $parts);
            return [
                'nombre' => $nombre,
                'apellido_paterno' => $apellidoPaterno,
                'apellido_materno' => $apellidoMaterno,
            ];
        }
    }
}
