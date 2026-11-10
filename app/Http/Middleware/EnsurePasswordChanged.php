<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    /**
     * S'assure que l'utilisateur a changé son mot de passe provisoire obligatoire.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password) {
            // Les CP/CPA traitent leur changement de mot de passe dans l'écran de première connexion (first-login)
            if ($user->isCpOrCpa() && $user->profile_confirmed_at === null) {
                if (! $request->routeIs('first-login', 'first-login.update', 'logout')) {
                    return redirect()->route('first-login');
                }

                return $next($request);
            }

            if (! $request->routeIs('password.change', 'password.change.update', 'logout')) {
                return redirect()->route('password.change');
            }
        }

        return $next($request);
    }
}
