<?php

namespace App\Http\Controllers;

use App\Models\TeamsAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TeamsUserApiController extends Controller
{
    /**
     * Masque la carte d'identifiants du tableau de bord tout en la conservant dans l'historique.
     */
    public function acknowledge(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        $account = TeamsAccount::where('user_id', $user->id)->first();
        if ($account) {
            $account->update([
                'is_acknowledged' => true,
                'acknowledged_at' => now(),
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Vos identifiants Teams ont été enregistrés dans votre espace historique.');
    }
}
