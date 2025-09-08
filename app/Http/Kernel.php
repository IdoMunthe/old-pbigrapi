<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    /**
     * The application's global HTTP middleware stack.
     *
     * @var array
     */
    protected $middleware = [
        \Illuminate\Foundation\Http\Middleware\CheckForMaintenanceMode::class,
        \App\Http\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \App\Http\Middleware\VerifyCsrfToken::class,
    ];

    /**
     * The application's route middleware.
     *
     * @var array
     */
    protected $routeMiddleware = [
        'auth' => \App\Http\Middleware\Authenticate::class,
        'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
        'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
        'apiguard' => \Chrisbjr\ApiGuard\Http\Middleware\ApiGuard::class,
        //'jwt.auth' => \Tymon\JWTAuth\Middleware\GetUserFromToken::class,
        //'jwt.refresh' => \Tymon\JWTAuth\Middleware\RefreshToken::class,
    ];
}

//NOTE:
////GetUserFromToken
//    This will check the header and query string (as explained above) for the presence of a token, and
//    attempts to decode it. The same events are fired, as above.
////
////RefreshToken
//    This middleware will again try to parse the token from the request, and in turn will refresh the
//    token (thus invalidating the old one) and return it as part of the next response.
//    This essentially yields a single use token flow, which reduces the window of attack if a token is compromised,
//    since it is only valid for the single request.
