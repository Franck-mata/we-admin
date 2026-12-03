<?php

namespace App\Http\Controllers\Cp;

use App\Http\Controllers\Controller;
use App\Models\TeamsAccount;
use App\Models\User;
use App\Services\TeamsMatchingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeamsAccountController extends Controller
{
    public function __construct(
        protected TeamsMatchingService $matchingService
    ) {}

    /**
     * Interface de gestion des comptes Teams (pour CP / CPA).
     */
    public function index(Request $request): View
    {
        // Resynchroniser à chaque visite pour rattacher les nouveaux étudiants inscrits
        $this->matchingService->syncAllUnlinked();

        $search = $request->query('search');

        $query = TeamsAccount::with('user');

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('teams_email', 'like', "%{$search}%");
            });
        }

        $accounts = $query->orderBy('full_name')->paginate(30)->withQueryString();

        $stats = [
            'total' => TeamsAccount::count(),
            'linked' => TeamsAccount::whereNotNull('user_id')->count(),
            'unlinked' => TeamsAccount::whereNull('user_id')->count(),
            'acknowledged' => TeamsAccount::where('is_acknowledged', true)->count(),
        ];

        $users = User::whereIn('role', ['student', 'cp', 'cpa'])
            ->orderBy('last_name')
            ->get();

        return view('cp.teams.index', compact('accounts', 'stats', 'users', 'search'));
    }

    /**
     * Import d'un fichier CSV / Excel (colonnes : Nom complet, Adresse email, Mot de passe).
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt'],
        ]);

        $file = $request->file('file');
        $rows = [];

        if (($handle = fopen($file->getRealPath(), 'r')) !== false) {
            $isHeader = true;
            while (($data = fgetcsv($handle, 2000, ',')) !== false) {
                // Détecter si le séparateur est point-virgule
                if (count($data) === 1 && str_contains($data[0], ';')) {
                    $data = str_getcsv($data[0], ';');
                }

                if ($isHeader) {
                    $isHeader = false;

                    continue;
                }

                if (count($data) >= 3) {
                    $rows[] = [
                        'full_name' => $data[0],
                        'email' => $data[1],
                        'password' => $data[2],
                    ];
                }
            }
            fclose($handle);
        }

        if (empty($rows)) {
            return redirect()->route('cp.teams.index')
                ->with('error', 'Le fichier est vide ou n\'a pas pu être lu. Assurez-vous d\'avoir les colonnes : Nom complet, Email Teams, Mot de passe.');
        }

        $result = $this->matchingService->importAccounts($rows, $request->user());

        return redirect()->route('cp.teams.index')
            ->with('success', "Importation terminée : {$result['created']} compte(s) créé(s), {$result['updated']} mis à jour.");
    }

    /**
     * Liaison manuelle d'un compte Teams à un utilisateur WeAdmin spécifique.
     */
    public function linkUser(Request $request, TeamsAccount $account): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $account->update([
            'user_id' => $validated['user_id'] ?: null,
        ]);

        return redirect()->route('cp.teams.index')
            ->with('success', "Attribution mise à jour pour {$account->full_name}.");
    }

    /**
     * Relance la détection automatique intelligente de tous les comptes non liés.
     */
    public function sync(): RedirectResponse
    {
        $linked = $this->matchingService->syncAllUnlinked();

        return redirect()->route('cp.teams.index')
            ->with('success', "Synchronisation terminée : {$linked} nouveau(x) compte(s) lié(s) automatiquement.");
    }
}
