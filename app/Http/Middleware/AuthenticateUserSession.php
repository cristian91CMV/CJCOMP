<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;

class AuthenticateUserSession extends AuthenticateSession
{
    public function handle($request, Closure $next)
    {
        $user = $request->user();

        if (! $request->hasSession() || ! $user || ! $user->getAuthPassword()) {
            return $next($request);
        }

        if ($this->guard()->viaRemember()) {
            $passwordHashFromCookie = explode('|', $request->cookies->get($this->guard()->getRecallerName()))[2] ?? null;

            if (! $passwordHashFromCookie || ! $this->validatePasswordHash($user->getAuthPassword(), $passwordHashFromCookie)) {
                $this->logout($request);
            }
        }

        $sessionKey = $this->sessionPasswordHashKey($user);

        if (! $request->session()->has($sessionKey)) {
            $this->storeUserPasswordHash($request, $user, $sessionKey);
        }

        if (! $this->validatePasswordHash($user->getAuthPassword(), $request->session()->get($sessionKey))) {
            $this->logout($request);
        }

        return tap($next($request), function () use ($request, $sessionKey): void {
            $user = $request->user();

            if ($user) {
                $this->storeUserPasswordHash($request, $user, $sessionKey);
            }
        });
    }

    private function sessionPasswordHashKey(object $user): string
    {
        return 'password_hash_'.$this->auth->getDefaultDriver().'_'.$user->getAuthIdentifier();
    }

    private function storeUserPasswordHash(Request $request, object $user, string $sessionKey): void
    {
        $request->session()->put($sessionKey, $this->guard()->hashPasswordForCookie($user->getAuthPassword()));
    }
}
