<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Cliente;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;


class UsuarioController extends Controller
{
    /**
     * Mostrar listado de usuarios (admins principalmente)
     */
    public function index()
    {
        return view('admin.usuarios.index');
    }

    /**
     * Mostrar formulario de creación
     */
    public function create()
    {
        $roles = Role::where('guard_name', 'web')->orderBy('name')->get();
        $clientes = Cliente::with('user')->orderBy('id', 'desc')->get();

        return view('admin.usuarios.create', compact('roles', 'clientes'));
    }

    /**
     * Guardar nuevo usuario
     */
    public function store(Request $request)
    {
        $tipo = $request->input('tipo_usuario', 'nuevo');
        $roleRule = Rule::exists('roles', 'name')->where('guard_name', 'web');

        if ($tipo === 'cliente') {
            $datos = $request->validate([
                'cliente_id' => 'required|exists:clientes,id',
                'rol' => ['nullable', $roleRule],
            ]);

            $cliente = Cliente::with('user')->findOrFail($datos['cliente_id']);
            if (! $cliente->user) {
                throw ValidationException::withMessages([
                    'cliente_id' => 'El cliente seleccionado no tiene una cuenta de usuario.',
                ]);
            }

            if (! empty($datos['rol'])) {
                $this->assertTechnicianCanBeRemoved($cliente->user, $datos['rol']);
                $cliente->user->syncRoles([$datos['rol']]);
            }

            return redirect()->route('admin.usuarios.index')
                ->with('success', empty($datos['rol'])
                    ? 'La cuenta del cliente se conserva sin cambios.'
                    : 'Rol asignado al usuario correctamente.');
        }

        $datos = $request->validate([
            'name' => 'required|string|max:255',
            'usuario' => [
                $request->input('rol') === 'cliente' ? 'required' : 'nullable',
                'string',
                'max:255',
                'unique:users,username',
            ],
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'rol' => ['required', $roleRule],
        ]);

        $nameParts = $this->splitFullName($datos['name']);
        $primerNombre = explode(' ', $nameParts['nombre'])[0];
        $nombreUsuario = $datos['rol'] === 'tecnico' ? trim($datos['name']) : $primerNombre;

        DB::transaction(function () use ($datos, $nameParts, $nombreUsuario): void {
            $user = User::create([
                'name' => $nombreUsuario,
                'username' => $datos['usuario'] ?? null,
                'email' => $datos['email'],
                'password' => Hash::make($datos['password']),
            ]);

            $user->assignRole($datos['rol']);

            if ($datos['rol'] === 'cliente') {
                Cliente::create([
                    'user_id' => $user->id,
                    'nombre' => $nameParts['nombre'],
                    'apellido_paterno' => $nameParts['apellido_paterno'],
                    'apellido_materno' => $nameParts['apellido_materno'],
                ]);
            }
        });

        return redirect()->route('admin.usuarios.index')
            ->with('success', 'Usuario creado correctamente');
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
        $roles = Role::where('guard_name', 'web')->orderBy('name')->get();
        $usuario->load('roles');

        return view('admin.usuarios.edit', compact('usuario', 'roles'));
    }

    /**
     * Actualizar usuario
     */
    public function update(Request $request, User $usuario)
    {
        $datos = $request->validate([
            'name' => 'required|string|max:255',
            'usuario' => [
                $request->input('rol') === 'cliente' ? 'required' : 'nullable',
                'string',
                'max:255',
                Rule::unique('users', 'username')->ignore($usuario->id),
            ],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($usuario->id)],
            'password' => 'nullable|string|min:8|confirmed',
            'rol' => ['required', Rule::exists('roles', 'name')->where('guard_name', 'web')],
        ]);

        if ($usuario->is(auth()->user()) && ! ($usuario->roles()->count() === 1 && $usuario->hasRole($datos['rol']))) {
            throw ValidationException::withMessages([
                'rol' => 'No puedes cambiar tu propio rol.',
            ]);
        }

        $this->assertTechnicianCanBeRemoved($usuario, $datos['rol']);

        $nameParts = $this->splitFullName($datos['name']);
        $primerNombre = explode(' ', $nameParts['nombre'])[0];
        $nombreUsuario = $datos['rol'] === 'tecnico' ? trim($datos['name']) : $primerNombre;

        DB::transaction(function () use ($usuario, $datos, $nameParts, $nombreUsuario): void {
            $userData = [
                'name' => $nombreUsuario,
                'email' => $datos['email'],
            ];
            if (array_key_exists('usuario', $datos)) {
                $userData['username'] = $datos['usuario'];
            }
            if (! empty($datos['password'])) {
                $userData['password'] = Hash::make($datos['password']);
            }

            $usuario->update($userData);
            $usuario->syncRoles([$datos['rol']]);

            if ($datos['rol'] === 'cliente') {
                $usuario->cliente()->updateOrCreate(
                    ['user_id' => $usuario->id],
                    [
                        'nombre' => $nameParts['nombre'],
                        'apellido_paterno' => $nameParts['apellido_paterno'],
                        'apellido_materno' => $nameParts['apellido_materno'],
                    ]
                );
            }
        });

        return redirect()->route('admin.usuarios.index')
            ->with('success', 'Usuario actualizado correctamente');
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

        if ($usuario->serviciosAsignados()->withTrashed()->exists()) {
            return back()->withErrors([
                'error' => 'Reasigna o desasigna sus servicios antes de eliminar este técnico.',
            ]);
        }

        if ($usuario->cliente?->servicios()->withTrashed()->exists()) {
            return back()->withErrors([
                'error' => 'No se puede eliminar una cuenta con servicios técnicos históricos.',
            ]);
        }

        $cliente = $usuario->cliente;
        if ($cliente && ($cliente->ventas()->exists() || $cliente->pedidos()->exists())) {
            return back()->withErrors([
                'error' => 'No se puede eliminar una cuenta con compras o pedidos registrados.',
            ]);
        }

        $usuario->delete();

        return redirect()->route('admin.usuarios.index')
            ->with('success', 'Usuario eliminado correctamente');
    }

    /**
     * Cambiar rol de usuario rápidamente (PATCH)
     */
    public function changeRole(Request $request, User $usuario)
    {
        if ($usuario->id === auth()->id()) {
            return response()->json(['error' => 'No puedes cambiar tu propio rol'], 403);
        }

        $datos = $request->validate([
            'rol' => ['required', Rule::exists('roles', 'name')->where('guard_name', 'web')],
        ]);

        $this->assertTechnicianCanBeRemoved($usuario, $datos['rol']);
        DB::transaction(function () use ($usuario, $datos): void {
            $usuario->syncRoles([$datos['rol']]);

            if ($datos['rol'] !== 'cliente' || $usuario->cliente) {
                return;
            }

            $nameParts = $this->splitFullName($usuario->name);
            $usuario->cliente()->updateOrCreate(
                ['user_id' => $usuario->id],
                [
                    'nombre' => $nameParts['nombre'],
                    'apellido_paterno' => $nameParts['apellido_paterno'],
                    'apellido_materno' => $nameParts['apellido_materno'],
                ]
            );
        });

        return response()->json([
            'success' => true,
            'message' => 'Rol actualizado correctamente',
        ]);
    }

    private function assertTechnicianCanBeRemoved(User $usuario, string $newRole): void
    {
        if (
            $usuario->hasRole('tecnico')
            && $newRole !== 'tecnico'
            && $usuario->serviciosAsignados()->withTrashed()->exists()
        ) {
            throw ValidationException::withMessages([
                'rol' => 'Reasigna o desasigna sus servicios antes de cambiar el rol del técnico.',
            ]);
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
