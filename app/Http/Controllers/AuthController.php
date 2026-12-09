<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Auditoire;
use App\Models\Student;
use App\Models\User;
use App\Services\NameNormalizer;
use App\Services\StudentQuarantineService;
use App\Services\TeamsMatchingService;
use App\Services\WeAdminCacheService;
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
        $auditoires = Auditoire::where('is_active', true)->orderBy('code')->get();

        return view('auth.register', [
            'auditoires' => $auditoires,
        ]);
    }

    /**
     * Traite l'inscription d'un nouvel étudiant (RM-16, RM-20).
     */
    public function register(RegisterRequest $request): RedirectResponse
    {
        $duplicateDetected = false;

        $user = DB::transaction(function () use ($request, &$duplicateDetected): User {
            $lastName = (string) $request->input('last_name');
            $middleName = $request->input('middle_name') ? (string) $request->input('middle_name') : null;
            $firstName = (string) $request->input('first_name');

            $nameKey = NameNormalizer::generateKey($lastName, $middleName, $firstName);
            $sortedKey = NameNormalizer::generateSortedKey($lastName, $middleName, $firstName);

            $auditoireId = $request->input('auditoire_id')
                ?? Auditoire::where('code', 'AP2A')->value('id');

            // 1. Recherche d'une fiche orpheline (sans compte user_id) ou d'un compte actif homologue
            $matchingStudents = Student::active()
                ->when($auditoireId, fn ($q) => $q->where('auditoire_id', $auditoireId))
                ->where(function ($q) use ($nameKey, $sortedKey): void {
                    $q->where('name_key', $nameKey);
                    if ($sortedKey !== '') {
                        $q->orWhere('sorted_name_key', $sortedKey);
                    }
                })
                ->orderBy('id')
                ->get();

            $orphanStudent = $matchingStudents->firstWhere('user_id', null);
            $existingAccountStudent = $matchingStudents->first(fn (Student $s) => $s->user_id !== null);

            $email = mb_strtolower((string) $request->input('email'), 'UTF-8');

            // Création du nouvel utilisateur (sans jamais écraser un compte existant tiers)
            $user = User::create([
                'role' => 'student',
                'auditoire_id' => $auditoireId,
                'last_name' => $lastName,
                'middle_name' => $middleName,
                'first_name' => $firstName,
                'email' => $email,
                'password' => Hash::make((string) $request->input('password')),
                'email_verified_at' => now(),
                'is_active' => true,
                'must_change_password' => false,
                'profile_confirmed_at' => now(),
            ]);

            if ($orphanStudent) {
                $orphanStudent->update([
                    'user_id' => $user->id,
                    'auditoire_id' => $auditoireId,
                    'last_name' => $user->last_name,
                    'middle_name' => $user->middle_name,
                    'first_name' => $user->first_name,
                    'name_key' => $nameKey,
                    'sorted_name_key' => $sortedKey,
                    'enrolled_at' => $orphanStudent->enrolled_at ?? now(),
                ]);
            } else {
                $newStudent = Student::create([
                    'user_id' => $user->id,
                    'auditoire_id' => $auditoireId,
                    'last_name' => $user->last_name,
                    'middle_name' => $user->middle_name,
                    'first_name' => $user->first_name,
                    'name_key' => $nameKey,
                    'sorted_name_key' => $sortedKey,
                    'enrolled_at' => now(),
                ]);

                // Si un compte étudiant homologue existe déjà dans le même auditoire, placer le doublon en quarantaine
                if ($existingAccountStudent) {
                    $duplicateDetected = true;
                    $reason = $existingAccountStudent->name_key === $nameKey ? 'exact_name_key' : 'swapped_tokens';
                    app(StudentQuarantineService::class)->quarantineStudent(
                        student: $newStudent,
                        actor: $user,
                        reason: $reason,
                        matchedStudent: $existingAccountStudent,
                        notes: "Doublon potentiel détecté automatiquement à l'inscription avec {$existingAccountStudent->full_name} (ID #{$existingAccountStudent->id})."
                    );
                }
            }

            return $user;
        });

        app(WeAdminCacheService::class)->invalidateLeaderboard();
        app(TeamsMatchingService::class)->syncForUser($user);

        Auth::login($user);

        $flash = $duplicateDetected
            ? 'Votre compte a été créé, mais un homonyme existait déjà dans cet auditoire. Votre fiche a été placée en vérification auprès du titulaire pour éviter tout doublon.'
            : 'Votre compte a été activé avec succès. Bienvenue sur WeAdmin !';

        return redirect()->route('student.dashboard')->with('status', $flash);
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
