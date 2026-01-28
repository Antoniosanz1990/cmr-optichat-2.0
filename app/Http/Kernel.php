<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    /**
     * Global HTTP middleware stack.
     * These run on EVERY request.
     */
    protected $middleware = [
        // Seguridad de hosts
        \App\Http\Middleware\TrustHosts::class,

        // Trust proxies (Cloudflare / hosting)
        \App\Http\Middleware\TrustProxies::class,

        // CORS
        \Illuminate\Http\Middleware\HandleCors::class,

        // Modo mantenimiento
        \App\Http\Middleware\PreventRequestsDuringMaintenance::class,

        // Normalizar cadenas
        \App\Http\Middleware\TrimStrings::class,

        // Deshabilitar cookies inseguras
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
    ];

    /**
     * Route middleware groups.
     */
    protected $middlewareGroups = [

        'web' => [
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,

            // Comparte errores de sesión con las vistas
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,

            // Protección CSRF
            \App\Http\Middleware\VerifyCsrfToken::class,

            // Resuelve bindings de rutas
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],

        'api' => [
            // Throttle
            'throttle:api',
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],
    ];

    /**
     * Route middleware.
     * Estos middlewares pueden ser asignados a rutas individuales.
     */
    protected $routeMiddleware = [
        // Autenticación
        'auth' => \App\Http\Middleware\Authenticate::class,

        // Redirigir si ya está autenticado
        'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,

        // Verificación email (no lo usas pero lo dejo por compatibilidad)
        'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,

        // Limitar llamadas
        'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,

        // Substituye route model bindings
        'bindings' => \Illuminate\Routing\Middleware\SubstituteBindings::class,

        // Tu Middleware MULTITENANT
        'tenant' => \App\Http\Middleware\SetTenantFromUser::class,
    ];
}
