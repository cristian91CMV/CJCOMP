<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Throwable;

class ForgotPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset emails and
    | includes a trait which assists in sending these notifications from
    | your application to your users. Feel free to explore this trait.
    |
    */

    use SendsPasswordResetEmails;

    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        try {
            $this->broker()->sendResetLink($request->only('email'));
        } catch (Throwable $exception) {
            // Keep the response identical for existing and unknown addresses.
            Log::error('No se pudo enviar un correo de restablecimiento.', [
                'exception_type' => $exception::class,
            ]);
        }

        $message = 'Si existe una cuenta con ese correo, recibirá instrucciones para restablecer su contraseña.';

        return $request->wantsJson()
            ? new JsonResponse(['message' => $message], 200)
            : back()->withInput($request->only('email'))->with('status', $message);
    }
}
