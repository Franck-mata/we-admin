<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Affiche le formulaire de connexion.
     */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * Traitement de la connexion (stub pour la phase 0, complété en phase 1).
     */
    public function login(Request $request): RedirectResponse
    {
        return back()->withErrors([
            'email' => 'La fonctionnalité de connexion sera activée en Phase 1.',
        ]);
    }

    /**
     * Déconnexion de l'utilisateur.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
