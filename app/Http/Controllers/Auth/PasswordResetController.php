<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\DirectResetPasswordRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

class PasswordResetController extends Controller
{
    /**
     * Affiche l'écran de demande et réinitialisation directe du mot de passe.
     */
    public function showLinkRequestForm(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Réinitialise directement le mot de passe sans passer par l'envoi d'un e-mail.
     * Recherche l'utilisateur par e-mail, met à jour le mot de passe et redirige vers la connexion.
     */
    public function directReset(DirectResetPasswordRequest $request): RedirectResponse
    {
        $email = mb_strtolower((string) $request->input('email'), 'UTF-8');
        $throttleKey = 'password-reset:'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->with('error', "Trop de tentatives de réinitialisation. Veuillez patienter {$seconds} secondes.");
        }

        RateLimiter::hit($throttleKey, 300); // 5 minutes

        $user = User::where('email', $email)->first();

        if (! $user) {
            return back()->withInput($request->only('email'))->withErrors([
                'email' => 'Aucun compte actif trouvé avec cette adresse e-mail.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make((string) $request->input('password')),
            'must_change_password' => false,
            'remember_token' => Str::random(60),
        ])->save();

        RateLimiter::clear($throttleKey);

        return redirect()->route('login')->with('status', 'Votre mot de passe a été mis à jour avec succès. Vous pouvez maintenant vous connecter avec votre nouveau mot de passe.');
    }

    /**
     * Envoie le lien de réinitialisation.
     * Note de sécurité : Réponse identique que l'adresse existe ou non (anti-énumération, RM-20, Section 9).
     */
    public function sendResetLinkEmail(ForgotPasswordRequest $request): RedirectResponse
    {
        $email = mb_strtolower((string) $request->input('email'), 'UTF-8');
        $throttleKey = 'password-reset:'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->with('error', "Trop de demandes de réinitialisation. Veuillez patienter {$seconds} secondes.");
        }

        RateLimiter::hit($throttleKey, 600); // 10 minutes

        $user = User::where('email', $email)->first();

        if ($user && $user->is_active) {
            try {
                $token = Password::broker()->createToken($user);
                $user->sendPasswordResetNotification($token);
            } catch (Throwable $e) {
                Log::error('Erreur lors de l\'envoi de l\'e-mail de réinitialisation (Brevo)', [
                    'email' => $email,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return back()->with('status', 'Si cette adresse e-mail correspond à un compte actif, un lien de réinitialisation vient de vous être envoyé.');
    }

    /**
     * Affiche l'écran de saisie du nouveau mot de passe.
     */
    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->input('email'),
        ]);
    }

    /**
     * Valide et applique la réinitialisation du mot de passe.
     */
    public function reset(ResetPasswordRequest $request): RedirectResponse
    {
        $status = Password::broker()->reset(
            [
                'email' => mb_strtolower((string) $request->input('email'), 'UTF-8'),
                'password' => $request->input('password'),
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $request->input('token'),
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'must_change_password' => false,
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', 'Votre mot de passe a été réinitialisé avec succès. Vous pouvez maintenant vous connecter.');
        }

        return back()->withErrors(['email' => 'Ce lien de réinitialisation est invalide ou a expiré.']);
    }
}
