<?php

namespace App\Http\Controllers;

use App\Services\RouteHashService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

class RouteHashController extends Controller
{
    /**
     * Résout un hash hexadécimal et redirige vers la route applicative correspondante.
     */
    public function resolve(string $hash): RedirectResponse
    {
        $routeName = RouteHashService::getRouteByHash($hash);

        if ($routeName && Route::has($routeName)) {
            return redirect()->route($routeName);
        }

        abort(404);
    }
}
