<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use App\Services\PasswordSessionService;
use Throwable;


class LoginController extends Controller
{
    use AuthenticatesUsers;
    use RedirectsIntendedDestination;

    /**
     * Redirección tras el login exitoso.
     */
    public function showLoginForm(Request $request)
    {
        $this->rememberIntendedDestination($request);

        return response()
            ->view('auth.login')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }
    protected function redirectTo()
    {
        $user = auth()->user();

        if ($user->hasRole('admin')) {
            return '/admin/dashboard';
        }

        if ($user->hasRole('tecnico')) {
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
        $request->validate(['password' => ['required', 'string']]);

        // Validamos que la contraseña actual coincida con la de la BD
        if (Hash::check($request->password, auth()->user()->password)) {
            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false], 422);
    }

    /**
     * PASO 2: Actualizar los datos del perfil.
     */
    public function updateProfile(Request $request, PasswordSessionService $passwordSessions)
    {
        $user = auth()->user();

        $request->validate([
            'usuario'       => [
                $user->hasRole('cliente') ? 'required' : 'nullable',
                'string',
                'max:255',
                Rule::unique('users', 'username')->ignore($user->id)
            ],
            'name'          => 'required|string|max:255',
            'email'         => 'required|email|max:255|unique:users,email,' . $user->id,
            'new_password'  => 'nullable|string|min:8|confirmed',
            'current_password' => 'required_with:new_password|current_password',
            'ci_nit'        => [
                'nullable',
                'string',
                'max:15',
                Rule::unique('clientes', 'ci_nit')->ignore($user->cliente?->id),
            ],
            'expedido'      => 'nullable|in:LP,SC,CB,OR,PT,CH,TJ,BE,PA,EXT',
            'telefono'      => 'nullable|string|max:20',
            'direccion'     => 'nullable|string|max:500',
            'razon_social'  => 'nullable|string|max:255',
            'nit'           => 'nullable|string|max:30',
            'imagen'        => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        // Actualizar campos del usuario

        $user->name = $request->name;
        if ($request->has('usuario')) {
            $user->username = $request->usuario;
        }
        $emailChanged = $user->email !== $request->email;
        $user->email = $request->email;

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        if ($request->filled('new_password')) {
            $user->password = Hash::make($request->new_password);
            $user->setRememberToken(Str::random(60));
        }

        // Procesar imagen si se envía
        if ($request->hasFile('imagen')) {
            // Borra avatar anterior si existe
            if ($user->avatar) {
                $folderOld = match (true) {
                    $user->hasRole('admin') => 'perfiles/admins',
                    $user->hasRole('tecnico') => 'perfiles/tecnicos',
                    default => 'perfiles/clientes',
                };
                \Storage::disk('public')->delete($folderOld . '/' . $user->avatar);
            }

            $file = $request->file('imagen');
            $folder = match (true) {
                $user->hasRole('admin') => 'perfiles/admins',
                $user->hasRole('tecnico') => 'perfiles/tecnicos',
                default => 'perfiles/clientes',
            };
            $avatarName = \Str::uuid() . '.' . $file->getClientOriginalExtension();

            // Guardar en storage/app/public/perfiles/admins o clientes
            $file->storeAs($folder, $avatarName, 'public');

            $user->avatar = $avatarName;
        }

        // Guardar usuario (nombre, email, password, avatar)
        $user->save();

        if ($request->filled('new_password')) {
            $passwordSessions->invalidateOtherSessions($user, $request->session()->getId());
        }

        if ($emailChanged) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (Throwable $exception) {
                Log::error('No se pudo enviar el correo de verificación.', [
                    'exception_type' => $exception::class,
                ]);
            }
        }

        // Actualizar tabla clientes
        if ($user->cliente) {
            $user->cliente->update([
                'nombre'    => $request->name,
                'ci_nit'    => $request->ci_nit,
                'expedido'  => $request->expedido,
                'telefono'  => $request->telefono,
                'direccion' => $request->direccion,
            ]);
            $user->cliente->datosFiscales()->updateOrCreate(
                ['cliente_id' => $user->cliente->id],
                [
                    'razon_social' => $request->razon_social,
                    'nit' => $request->nit,
                ]
            );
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
        } elseif ($user->hasRole('tecnico')) {
            session()->flash('success', 'Hola '.$user->name.', revisa tus servicios asignados.');
        } elseif ($user->hasRole('cliente')) {
            session()->flash('success', 'Hola '.$user->name.', es un gusto verte de nuevo.');
        } else {
            return $this->redirectToIntendedDestination($request, route('landing'));
        }

        $fallback = $user->hasRole('admin') || $user->hasRole('tecnico')
            ? route('admin.dashboard')
            : route('cliente.inicio');

        return $this->redirectToIntendedDestination($request, $fallback);
    }
}
