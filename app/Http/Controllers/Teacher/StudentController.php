<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Auditoire;
use App\Models\Student;
use App\Models\StudentQuarantine;
use App\Services\NameNormalizer;
use App\Services\StudentQuarantineService;
use App\Services\WeAdminCacheService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function __construct(
        protected StudentQuarantineService $quarantineService,
        protected WeAdminCacheService $cacheService
    ) {}

    /**
     * Met à jour les informations d'un étudiant (nom, postnom, prénom, auditoire).
     */
    public function update(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'last_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'auditoire_id' => ['required', 'exists:auditoires,id'],
        ]);

        $lastName = trim((string) $validated['last_name']);
        $middleName = ! empty($validated['middle_name']) ? trim((string) $validated['middle_name']) : null;
        $firstName = trim((string) $validated['first_name']);

        $student->update([
            'last_name' => $lastName,
            'middle_name' => $middleName,
            'first_name' => $firstName,
            'auditoire_id' => (int) $validated['auditoire_id'],
            'name_key' => NameNormalizer::generateKey($lastName, $middleName, $firstName),
            'sorted_name_key' => NameNormalizer::generateSortedKey($lastName, $middleName, $firstName),
        ]);

        if ($student->user && in_array($student->user->role, ['student', 'cp', 'cpa'], true)) {
            $student->user->update([
                'last_name' => $lastName,
                'middle_name' => $middleName,
                'first_name' => $firstName,
                'auditoire_id' => (int) $validated['auditoire_id'],
            ]);
        }

        $this->cacheService->invalidateLeaderboard();

        return back()->with('success', "La fiche de {$student->full_name} a été mise à jour.");
    }

    /**
     * Place un étudiant suspect / fantôme en quarantaine.
     */
    public function quarantine(Request $request, Student $student): RedirectResponse
    {
        if ($student->user && in_array($student->user->role, ['teacher', 'cp', 'cpa'], true)) {
            return back()->with('error', 'Impossible de placer un compte responsable (Titulaire, CP ou CPA) en quarantaine.');
        }

        $this->quarantineService->quarantineStudent(
            student: $student,
            actor: $request->user(),
            reason: 'manual_quarantine',
            notes: $request->input('notes', 'Mis en quarantaine manuellement par le titulaire.')
        );

        return back()->with('success', "{$student->full_name} a été placé en quarantaine.");
    }

    /**
     * Supprime définitivement un étudiant fantôme ou doublon.
     */
    public function destroy(Request $request, Student $student): RedirectResponse
    {
        if ($student->user && in_array($student->user->role, ['teacher', 'cp', 'cpa'], true)) {
            return back()->with('error', 'Impossible de supprimer directement un compte Titulaire, CP ou CPA depuis la liste des étudiants.');
        }

        $name = $student->full_name;
        $this->quarantineService->permanentlyDeleteStudent($student, $request->user());

        return back()->with('success', "L'étudiant {$name} a été supprimé définitivement.");
    }

    /**
     * Affiche la liste des étudiants en quarantaine (doublons et fantômes).
     */
    public function quarantineIndex(Request $request): View
    {
        $auditoireId = $request->filled('auditoire_id') ? (int) $request->query('auditoire_id') : null;

        $quarantines = StudentQuarantine::with(['student', 'matchedStudent', 'user', 'auditoire'])
            ->where('status', 'quarantined')
            ->when($auditoireId !== null, fn ($q) => $q->where('auditoire_id', $auditoireId))
            ->orderByDesc('created_at')
            ->paginate(20);

        $activeStudents = Student::active()
            ->when($auditoireId !== null, fn ($q) => $q->where('auditoire_id', $auditoireId))
            ->orderBy('last_name')
            ->get(['id', 'auditoire_id', 'last_name', 'middle_name', 'first_name']);

        $auditoires = Auditoire::orderBy('code')->get();

        return view('teacher.students.quarantine', [
            'quarantines' => $quarantines,
            'activeStudents' => $activeStudents,
            'auditoires' => $auditoires,
            'selectedAuditoireId' => $auditoireId,
        ]);
    }

    /**
     * Lance la détection automatique des doublons et étudiants fantômes.
     */
    public function detectQuarantine(Request $request): RedirectResponse
    {
        $auditoireId = $request->filled('auditoire_id') ? (int) $request->input('auditoire_id') : null;
        $result = $this->quarantineService->detectAndQuarantine($request->user(), $auditoireId);

        if ($result['total_quarantined'] === 0) {
            return back()->with('success', 'Analyse terminée : aucun doublon ni étudiant fantôme détecté.');
        }

        return back()->with(
            'success',
            "Analyse terminée : {$result['duplicates_found']} doublon(s) et {$result['phantoms_found']} fantôme(s) placé(s) en quarantaine."
        );
    }

    /**
     * Restaure un étudiant depuis la quarantaine.
     */
    public function restoreQuarantine(Request $request, StudentQuarantine $quarantine): RedirectResponse
    {
        $this->quarantineService->restore($quarantine, $request->user());

        return back()->with('success', "{$quarantine->student_name_snapshot} a été restauré dans la liste officielle.");
    }

    /**
     * Fusionne un doublon en quarantaine vers un compte étudiant principal.
     */
    public function mergeQuarantine(Request $request, StudentQuarantine $quarantine): RedirectResponse
    {
        $validated = $request->validate([
            'primary_student_id' => ['required', 'exists:students,id'],
        ]);

        $primary = Student::findOrFail((int) $validated['primary_student_id']);
        $this->quarantineService->mergeIntoPrimary($quarantine, $primary, $request->user());

        return back()->with('success', "Doublon fusionné avec succès vers {$primary->full_name}.");
    }

    /**
     * Supprime définitivement une entrée en quarantaine (et son éventuel compte étudiant).
     */
    public function destroyQuarantine(Request $request, StudentQuarantine $quarantine): RedirectResponse
    {
        if ($quarantine->student) {
            if ($quarantine->student->user && in_array($quarantine->student->user->role, ['teacher', 'cp', 'cpa'], true)) {
                return back()->with('error', 'Compte responsable protégé.');
            }
            $this->quarantineService->permanentlyDeleteStudent($quarantine->student, $request->user(), $quarantine);
        } else {
            $quarantine->update([
                'status' => 'deleted',
                'resolved_by' => $request->user()->id,
                'resolved_at' => now(),
            ]);
        }

        return back()->with('success', "{$quarantine->student_name_snapshot} a été supprimé définitivement.");
    }
}
