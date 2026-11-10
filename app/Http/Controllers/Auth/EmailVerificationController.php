<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class EmailVerificationController extends Controller
{
    /**
     * Affiche l'écran d'attente de vérification d'e-mail.
     */
    public function notice(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user && $user->hasVerifiedEmail()) {
            return redirect()->route('student.dashboard');
        }

        return view('auth.verify-email');
    }

    /**
     * Valide le lien signé de vérification d'e-mail.
     */
    public function verify(Request $request): RedirectResponse
    {
        $userId = $request->route('id');
        $hash = (string) $request->route('hash');

        /** @var User|null $user */
        $user = User::find($userId);

        if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            abort(403, 'Lien de vérification invalide ou altéré.');
        }

        if (! $request->hasValidSignature()) {
            abort(403, 'Ce lien de vérification a expiré.');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        if (Auth::check() && Auth::id() === $user->id) {
            return redirect()->route('student.dashboard')->with('status', 'Votre adresse e-mail a été vérifiée avec succès. Bienvenue sur WeAdmin !');
        }

        return redirect()->route('login')->with('status', 'Votre adresse e-mail a été vérifiée avec succès. Vous pouvez maintenant vous connecter.');
    }

    /**
     * Renvoie le lien de vérification avec limitation de débit (RM-20 : max 3 par heure).
     */
    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('student.dashboard');
        }

        $throttleKey = 'resend-verification:'.$user->id;

        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $minutes = ceil($seconds / 60);

            return back()->with('error', "Limite d'envois atteinte. Veuillez patienter {$minutes} minute(s) avant de demander un nouvel e-mail.");
        }

        try {
            $user->sendEmailVerificationNotification();
            RateLimiter::hit($throttleKey, 3600); // Fenêtre d'une heure

            return back()->with('status', 'Un nouveau lien de vérification vous a été envoyé.');
        } catch (Throwable $e) {
            Log::error('Erreur lors de l\'envoi de l\'e-mail de vérification (Brevo)', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'E-mail non envoyé, contactez le titulaire pour faire valider manuellement votre compte.');
        }
    }
}
