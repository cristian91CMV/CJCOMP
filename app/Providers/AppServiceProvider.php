<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \App\Models\Servicio::observe(\App\Observers\ServicioObserver::class);

        VerifyEmail::toMailUsing(function (object $notifiable, string $verificationUrl): MailMessage {
            $data = [
                'name' => $notifiable->name,
                'url' => $verificationUrl,
                'expiration' => config('auth.verification.expire', 60),
                'appName' => config('app.name', 'CJCOMP'),
                'logoPath' => public_path('assets/img/logo-email.png'),
            ];

            return (new MailMessage)
                ->subject('Verifica tu correo | CJCOMP')
                ->view('emails.email-verification', $data)
                ->text('emails.email-verification-text', $data);
        });

        $appUrl = (string) config('app.url');
        $scheme = parse_url($appUrl, PHP_URL_SCHEME);

        if (parse_url($appUrl, PHP_URL_HOST)) {
            URL::forceRootUrl(rtrim($appUrl, '/'));
            URL::forceScheme($scheme ?: 'http');
        }
    }
}
