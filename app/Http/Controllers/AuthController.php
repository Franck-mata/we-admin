<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Student;
use App\Models\User;
use App\Services\NameNormalizer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Affiche l'écran de connexion.
     */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * Traite la requête de connexion avec limitation de débit (RM-20, Section 9).
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();
        $user->update(['last_login_at' => now()]);

        return $this->redirectAfterLogin($user);
    }

    /**
     * Affiche l'écran d'inscription pour les étudiants.
     */
    public function showRegisterForm(): View
    {
        return view('auth.register');
    }

    /**
     * Traite l'inscription d'un nouvel étudiant (RM-16, RM-20).
     */
    public function register(RegisterRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = User::create([
                'role' => 'student',
                'last_name' => $request->input('last_name'),
                'middle_name' => $request->input('middle_name'),
                'first_name' => $request->input('first_name'),
                'email' => mb_strtolower((string) $request->input('email'), 'UTF-8'),
                'password' => Hash::make((string) $request->input('password')),
                'email_verified_at' => now(),
                'is_active' => true,
                'must_change_password' => false,
                'profile_confirmed_at' => now(),
            ]);

            Student::create([
                'user_id' => $user->id,
                'last_name' => $user->last_name,
                'middle_name' => $user->middle_name,
                'first_name' => $user->first_name,
                'name_key' => NameNormalizer::generateKey($user->last_name, $user->middle_name, $user->first_name),
                'enrolled_at' => now(),
            ]);

            return $user;
        });

        Auth::login($user);

        return redirect()->route('student.dashboard')->with('status', 'Votre compte a été créé et activé avec succès. Bienvenue sur WeAdmin !');
    }

    /**
     * Déconnecte l'utilisateur.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Vous avez été déconnecté avec succès.');
    }

    /**
     * Détermine la destination de redirection selon le rôle et l'état du compte.
     */
    protected function redirectAfterLogin(User $user): RedirectResponse
    {
        // 1. Première connexion CP/CPA : confirmation obligatoire du profil
        if ($user->isCpOrCpa() && $user->profile_confirmed_at === null) {
            return redirect()->route('first-login');
        }

        // 2. Changement obligatoire du mot de passe (titulaire ou mot de passe réinitialisé)
        if ($user->must_change_password) {
            return redirect()->route('password.change');
        }

        // 3. Activation automatique pour les étudiants (pas besoin de Brevo)
        if ($user->isStudent() && ! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        // 4. Redirection vers le tableau de bord respectif
        if ($user->isTeacher()) {
            return redirect()->intended(route('teacher.dashboard'));
        }

        if ($user->isCpOrCpa()) {
            return redirect()->intended(route('cp.dashboard'));
        }

        return redirect()->intended(route('student.dashboard'));
    }
}
