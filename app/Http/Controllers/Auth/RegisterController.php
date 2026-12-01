<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Cliente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Throwable;

class RegisterController extends Controller
{
    use RedirectsIntendedDestination;

    public function __construct()
    {
        $this->middleware('guest');
    }

    protected function validator(array $data)
    {
        return Validator::make($data, [
            'name'              => ['required', 'string', 'max:255'],
            'usuario'           => ['required', 'string', 'max:255', 'unique:users,username'],
            'apellido_paterno'  => ['required', 'string', 'max:255'],
            'apellido_materno'  => ['nullable', 'string', 'max:255'],
            'ci_nit'            => ['nullable', 'string', 'max:15', 'unique:clientes,ci_nit'],
            'expedido'          => ['nullable', 'in:LP,SC,CB,OR,PT,CH,TJ,BE,PA,EXT'],
            'telefono'          => ['nullable', 'string', 'max:20'],
            'direccion'         => ['nullable', 'string', 'max:500'],
            'razon_social'      => ['nullable', 'string', 'max:255'],
            'nit'               => ['nullable', 'string', 'max:30'],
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
            'username' => $request->usuario,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'avatar'   => $avatarName,
        ]);

        // Asignar rol cliente
        $user->assignRole('cliente');

        // Crear perfil cliente
        Cliente::create([
            'user_id'          => $user->id,
            'nombre'           => $request->name,
            'apellido_paterno' => $request->apellido_paterno,
            'apellido_materno' => $request->apellido_materno,
            'ci_nit'           => $request->ci_nit,
            'expedido'         => $request->expedido,
            'telefono'         => $request->telefono,
            'direccion'        => $request->direccion,
        ]);
        if ($request->filled('razon_social') || $request->filled('nit')) {
            $user->cliente->datosFiscales()->create([
                'razon_social' => $request->razon_social,
                'nit' => $request->nit,
            ]);
        }

        // Login automático
        auth()->login($user);

        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            Log::error('No se pudo enviar el correo de verificación.', [
                'exception_type' => $exception::class,
            ]);
        }

        // Redirección según rol
        return $this->redirectToIntendedDestination($request, $this->redirectToRoute($user))
            ->with('success', 'Tu cuenta está lista. Revisa tu correo para verificar la dirección registrada.');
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
    public function showRegistrationForm(Request $request)
    {
        $this->rememberIntendedDestination($request);

        return view('auth.register');
    }
}
