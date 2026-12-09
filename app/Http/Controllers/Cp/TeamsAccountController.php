<?php

namespace App\Http\Controllers\Cp;

use App\Http\Controllers\Controller;
use App\Models\TeamsAccount;
use App\Services\TeamsMatchingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ZipArchive;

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

        $search = trim((string) $request->query('search', ''));
        $statusFilter = (string) $request->query('status', 'all');

        $query = TeamsAccount::with('user.auditoire');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('teams_email', 'like', "%{$search}%");
            });
        }

        if ($statusFilter === 'linked') {
            $query->whereNotNull('user_id');
        } elseif ($statusFilter === 'unlinked') {
            $query->whereNull('user_id');
        }

        $accounts = $query->orderBy('full_name')->paginate(30)->withQueryString();

        $stats = [
            'total' => TeamsAccount::count(),
            'linked' => TeamsAccount::whereNotNull('user_id')->count(),
            'unlinked' => TeamsAccount::whereNull('user_id')->count(),
            'acknowledged' => TeamsAccount::where('is_acknowledged', true)->count(),
        ];

        return view('cp.teams.index', compact('accounts', 'stats', 'search', 'statusFilter'));
    }

    /**
     * Import d'un fichier Excel (.xlsx) ou CSV (.csv/.txt) avec détection intelligente des colonnes.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx'],
        ], [
            'file.mimes' => 'Format supporté : fichier Excel (.xlsx) ou CSV (.csv, .txt).',
        ]);

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());

        $rawMatrix = $extension === 'xlsx'
            ? $this->parseXlsxRows($file->getRealPath())
            : $this->parseCsvRows($file->getRealPath());

        $rows = $this->extractTeamsRows($rawMatrix);

        if (empty($rows)) {
            return redirect()->route('cp.teams.index')
                ->with('error', 'Aucune ligne valide trouvée. Vérifiez que votre fichier contient les colonnes : Nom (ou Nom complet), Email Teams et Mot de passe.');
        }

        $result = $this->matchingService->importAccounts($rows, $request->user());
        $linkedAuto = $this->matchingService->syncAllUnlinked();
        $totalLinked = $result['linked'] + $linkedAuto;

        return redirect()->route('cp.teams.index')
            ->with('success', "Importation réussie : {$result['created']} créé(s), {$result['updated']} mis à jour, {$totalLinked} lié(s) automatiquement aux comptes étudiants.");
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

    /**
     * Lit un fichier CSV/TSV/TXT en gérant UTF-8 BOM, Windows-1252 et séparateurs (, ; \t).
     *
     * @return list<list<string>>
     */
    private function parseCsvRows(string $path): array
    {
        $content = file_get_contents($path);
        if ($content === false || $content === '') {
            return [];
        }

        // Retirer BOM UTF-8
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;

        // Convertir Windows-1252 / ISO-8859-1 vers UTF-8 si nécessaire
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252,ISO-8859-1');
        }

        $lines = preg_split('/\r\n|\r|\n/', $content) ?: [];
        $matrix = [];

        // Détecter le délimiteur sur la 1re ligne non vide
        $delimiter = ',';
        foreach ($lines as $line) {
            if (trim($line) !== '') {
                $semiCount = substr_count($line, ';');
                $commaCount = substr_count($line, ',');
                $tabCount = substr_count($line, "\t");
                if ($tabCount > $semiCount && $tabCount > $commaCount) {
                    $delimiter = "\t";
                } elseif ($semiCount >= $commaCount && $semiCount > 0) {
                    $delimiter = ';';
                }
                break;
            }
        }

        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $cols = str_getcsv($line, $delimiter);
            $matrix[] = array_map(fn ($v) => trim((string) $v), $cols);
        }

        return $matrix;
    }

    /**
     * Lit nativement un classeur Excel .xlsx via ZipArchive + SimpleXML sans dépendance externe.
     *
     * @return list<list<string>>
     */
    private function parseXlsxRows(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            return [];
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return [];
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $xml = @simplexml_load_string($sharedXml);
            if ($xml && isset($xml->si)) {
                foreach ($xml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $text = '';
                        foreach ($si->r as $r) {
                            $text .= (string) ($r->t ?? '');
                        }
                        $sharedStrings[] = $text;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            return [];
        }

        $sheet = @simplexml_load_string($sheetXml);
        if (! $sheet || ! isset($sheet->sheetData->row)) {
            return [];
        }

        $matrix = [];
        foreach ($sheet->sheetData->row as $row) {
            $rowValues = [];
            foreach ($row->c as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colLetters = preg_replace('/[0-9]/', '', $ref) ?: '';
                $colIndex = $this->columnLettersToIndex($colLetters);
                while (count($rowValues) < $colIndex) {
                    $rowValues[] = '';
                }

                $type = (string) ($cell['t'] ?? '');
                $val = '';
                if ($type === 's') {
                    $idx = (int) ($cell->v ?? 0);
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) ($cell->is->t ?? '');
                } else {
                    $val = (string) ($cell->v ?? '');
                }
                $rowValues[$colIndex] = trim($val);
            }
            if (array_filter($rowValues, fn ($v) => $v !== '')) {
                $matrix[] = $rowValues;
            }
        }

        return $matrix;
    }

    private function columnLettersToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }

    /**
     * Extrait [full_name, email, password] depuis n'importe quel agencement Excel courant :
     * - [Nom complet, Email, Mot de passe]
     * - [N°, Nom complet, Email, Mot de passe]
     * - [Nom, Postnom, Prénom, Email, Mot de passe] (ou avec N° au début).
     *
     * @param  list<list<string>>  $matrix
     * @return list<array{full_name: string, email: string, password: string}>
     */
    private function extractTeamsRows(array $matrix): array
    {
        if (empty($matrix)) {
            return [];
        }

        $rows = [];
        $headerChecked = false;

        foreach ($matrix as $cols) {
            $nonEmpty = array_values(array_filter($cols, fn ($v) => $v !== ''));
            if (empty($nonEmpty)) {
                continue;
            }

            // Repérer la colonne contenant l'adresse e-mail (@)
            $emailIdx = null;
            foreach ($cols as $idx => $val) {
                if (filter_var($val, FILTER_VALIDATE_EMAIL)) {
                    $emailIdx = $idx;
                    break;
                }
            }

            // Si la 1re ligne est une ligne d'en-tête (pas d'email valide), on la saute
            if (! $headerChecked && $emailIdx === null) {
                $headerChecked = true;

                continue;
            }
            $headerChecked = true;

            if ($emailIdx === null) {
                continue;
            }

            $email = $cols[$emailIdx];

            // Construire le nom complet à partir des colonnes avant l'email (en ignorant un éventuel numéro N°)
            $nameParts = [];
            for ($i = 0; $i < $emailIdx; $i++) {
                $val = trim((string) ($cols[$i] ?? ''));
                if ($val === '' || ($i === 0 && is_numeric($val))) {
                    continue;
                }
                $nameParts[] = $val;
            }

            // Si aucune colonne avant l'email, prendre une colonne texte non-email après l'email
            $password = '';
            for ($i = $emailIdx + 1, $len = count($cols); $i < $len; $i++) {
                $val = trim((string) ($cols[$i] ?? ''));
                if ($val !== '') {
                    $password = $val;
                    break;
                }
            }

            if (empty($nameParts)) {
                continue;
            }

            $rows[] = [
                'full_name' => implode(' ', $nameParts),
                'email' => $email,
                'password' => $password !== '' ? $password : 'Isipa2026',
            ];
        }

        return $rows;
    }
}
