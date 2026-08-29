<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;


class LoginController extends Controller
{
    use AuthenticatesUsers;

    /**
     * Redirección tras el login exitoso.
     */
    public function showLoginForm()
    {
        return view('auth.login');
    }
    protected function redirectTo()
    {
        $user = auth()->user();

        if ($user->hasRole('admin')) {
            return '/admin/dashboard';
        }

        if ($user->hasRole('cliente')) {
            return '/cliente/inicio';
        }

        return '/';
    }

    public function __construct()
    {
        $this->middleware('guest')->except(['logout', 'verificarActual', 'updateProfile']);
        $this->middleware('auth')->only(['logout', 'verificarActual', 'updateProfile']);
    }

    /**
     * Cerrar sesión y redirigir al login.
     */
    public function logout(Request $request)
    {
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }


    /**
     * PASO 1: Verificar contraseña vía AJAX.
     */
    public function verificarActual(Request $request)
    {
        // Validamos que la contraseña actual coincida con la de la BD
        if (Hash::check($request->password, auth()->user()->password)) {
            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false], 422);
    }

    /**
     * PASO 2: Actualizar los datos del perfil.
     */
    public function updateProfile(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'usuario'       => [
                $user->hasRole('cliente') ? 'required' : 'nullable',
                'string',
                'max:255',
                Rule::unique('clientes', 'usuario')->ignore($user->cliente?->id)
            ],
            'name'          => 'required|string|max:255',
            'email'         => 'required|email|max:255|unique:users,email,' . $user->id,
            'new_password'  => 'nullable|string|min:8|confirmed',
            'ci_nit'        => [
                'nullable',
                'string',
                'max:15',
                Rule::unique('clientes', 'ci_nit')->ignore($user->cliente?->id),
            ],
            'expedido'      => 'nullable|in:LP,SC,CB,OR,PT,CH,TJ,BE,PA,EXT',
            'telefono'      => 'nullable|string|max:20',
            'direccion'     => 'nullable|string|max:500',
            'imagen'        => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        // Actualizar campos del usuario

        $user->name = $request->name;
        $user->email = $request->email;

        if ($request->filled('new_password')) {
            $user->password = Hash::make($request->new_password);
        }

        // Procesar imagen si se envía
        if ($request->hasFile('imagen')) {
            // Borra avatar anterior si existe
            if ($user->avatar) {
                $folderOld = $user->hasRole('admin') ? 'perfiles/admins' : 'perfiles/clientes';
                \Storage::disk('public')->delete($folderOld . '/' . $user->avatar);
            }

            $file = $request->file('imagen');
            $folder = $user->hasRole('admin') ? 'perfiles/admins' : 'perfiles/clientes';
            $avatarName = \Str::uuid() . '.' . $file->getClientOriginalExtension();

            // Guardar en storage/app/public/perfiles/admins o clientes
            $file->storeAs($folder, $avatarName, 'public');

            $user->avatar = $avatarName;
        }

        // Guardar usuario (nombre, email, password, avatar)
        $user->save();

        // Actualizar tabla clientes
        if ($user->cliente) {
            $user->cliente->update([
                'usuario'   => $request->usuario, // Aquí SÍ existe la columna
                'nombre'    => $request->name,
                'ci_ nit'   => $request->ci_nit,
                'expedido'  => $request->expedido,
                'telefono'  => $request->telefono,
                'direccion' => $request->direccion,
            ]);
        }

        return response()->json([
            'success'    => true,
            'message'    => 'Perfil actualizado correctamente',
            'avatar_url' => $user->avatar_url,
            'name'       => $user->name,
            'email'      => $user->email,
        ]);
    }
    protected function authenticated(Request $request, $user)
    {
        if ($user->hasRole('admin')) {
            session()->flash('status', 'Modo Administrador Activo. Control total del sistema.');
            return redirect()->route('admin.dashboard');
        }

        session()->flash('success', 'Hola ' . $user->name . ', es un gusto verte de nuevo.');
        return redirect()->route('cliente.inicio');
    }
}
