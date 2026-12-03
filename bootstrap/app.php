<?php

use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsureProfileConfirmed;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Faire confiance au reverse-proxy (ex. InfinityFree) pour détecter correctement
        // HTTPS via X-Forwarded-* et éviter les boucles de redirection.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_PREFIX,
        );

        $middleware->web(append: [
            SecurityHeaders::class,
        ]);

        // Redirection personnalisée pour les utilisateurs déjà authentifiés (middleware guest)
        // Évite la boucle infinie vers "/" qui provoquait l'erreur ERR_TOO_MANY_REDIRECTS et le blocage des cookies
        $middleware->redirectUsersTo(function (Request $request) {
            $user = $request->user();
            if (! $user) {
                return route('login');
            }

            if ($user->isTeacher()) {
                return route('teacher.dashboard');
            }

            if ($user->isCpOrCpa()) {
                return route('cp.dashboard');
            }

            return route('student.dashboard');
        });

        $middleware->alias([
            'role' => EnsureRole::class,
            'confirmed.profile' => EnsureProfileConfirmed::class,
            'changed.password' => EnsurePasswordChanged::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
