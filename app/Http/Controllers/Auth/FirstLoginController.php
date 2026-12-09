<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\FirstLoginRequest;
use App\Models\User;
use App\Services\NameNormalizer;
use App\Services\TeamsMatchingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class FirstLoginController extends Controller
{
    /**
     * Affiche l'écran de première connexion pour les chefs de promotion (RM-18).
     */
    public function show(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->profile_confirmed_at !== null) {
            return redirect()->route('cp.dashboard');
        }

        return view('auth.first-login', [
            'user' => $user,
        ]);
    }

    /**
     * Confirme l'identité et enregistre le mot de passe définitif du CP/CPA.
     */
    public function update(FirstLoginRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        DB::transaction(function () use ($user, $request): void {
            $lastName = $request->input('last_name');
            $middleName = $request->input('middle_name');
            $firstName = $request->input('first_name');

            // 1. Mise à jour du compte utilisateur
            $user->update([
                'last_name' => $lastName,
                'middle_name' => $middleName,
                'first_name' => $firstName,
                'password' => Hash::make((string) $request->input('password')),
                'must_change_password' => false,
                'profile_confirmed_at' => now(),
            ]);

            // 2. Synchronisation de la fiche étudiante liée (RM-18)
            if ($user->student) {
                $user->student->update([
                    'last_name' => $lastName,
                    'middle_name' => $middleName,
                    'first_name' => $firstName,
                    'name_key' => NameNormalizer::generateKey($lastName, $middleName, $firstName),
                ]);
            }
        });

        app(TeamsMatchingService::class)->syncForUser($user->fresh());

        return redirect()->route('cp.dashboard')->with('status', 'Votre profil a été confirmé et votre mot de passe a été mis à jour avec succès.');
    }
}
