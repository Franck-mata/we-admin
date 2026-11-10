<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileConfirmed
{
    /**
     * S'assure que le CP ou CPA a confirmé son profil lors de sa première connexion (RM-18).
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isCpOrCpa() && $user->profile_confirmed_at === null) {
            if (! $request->routeIs('first-login', 'first-login.update', 'logout')) {
                return redirect()->route('first-login');
            }
        }

        return $next($request);
    }
}
