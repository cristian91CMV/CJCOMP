<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Cliente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class RegisterController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest');
    }

    protected function validator(array $data)
    {
        return Validator::make($data, [
            'name'              => ['required', 'string', 'max:255'],
            'apellido_paterno'  => ['required', 'string', 'max:255'],
            'apellido_materno'  => ['nullable', 'string', 'max:255'],
            'ci_nit'            => ['nullable', 'string', 'max:15', 'unique:clientes,ci_nit'],
            'expedido'          => ['nullable', 'in:LP,SC,CB,OR,PT,CH,TJ,BE,PA,EXT'],
            'telefono'          => ['nullable', 'string', 'max:20'],
            'direccion'         => ['nullable', 'string', 'max:500'],
            'email'             => ['required', 'email', 'max:255', 'unique:users,email'],
            'password'          => ['required', 'string', 'min:8', 'confirmed'],
            'imagen'            => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);
    }

    public function register(Request $request)
    {
        $this->validator($request->all())->validate();

        // Procesar imagen
        $avatarName = null;
        if ($request->hasFile('imagen')) {
            $file = $request->file('imagen');
            $avatarName = Str::uuid() . '.' . $file->getClientOriginalExtension();
            $file->storeAs('perfiles/clientes', $avatarName, 'public');
        }

        // Crear usuario
        $user = User::create([
            'name'     => $request->name,
            'usuario'  => $request->usuario,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'avatar'   => $avatarName,
        ]);

        // Asignar rol cliente
        $user->assignRole('cliente');

        // Crear perfil cliente
        Cliente::create([
            'user_id'          => $user->id,
            'usuario'          => $request->usuario,
            'nombre'           => $request->name,
            'apellido_paterno' => $request->apellido_paterno,
            'apellido_materno' => $request->apellido_materno,
            'ci_nit'           => $request->ci_nit,
            'expedido'         => $request->expedido,
            'telefono'         => $request->telefono,
            'direccion'        => $request->direccion,
        ]);

        // Login automático
        auth()->login($user);

        // Redirección según rol
        return redirect($this->redirectToRoute($user));
    }

    protected function redirectToRoute(User $user)
    {
        if ($user->hasRole('admin')) {
            return route('admin.dashboard');
        } elseif ($user->hasRole('cliente')) {
            return route('cliente.inicio');
        } else {
            return route('landing');
        }
    }

    // Mostrar formulario de registro
    public function showRegistrationForm()
    {
        return view('auth.register');
    }
}
