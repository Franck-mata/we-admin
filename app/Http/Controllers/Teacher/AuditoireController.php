<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Auditoire;
use App\Services\WeAdminCacheService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AuditoireController extends Controller
{
    /**
     * Liste des auditoires et statistiques de promotion (Point 5).
     */
    public function index(): View
    {
        $auditoires = Auditoire::withCount([
            'students',
            'courses',
            'sessions',
            'users as cp_count' => fn ($q) => $q->whereIn('role', ['cp', 'cpa']),
        ])
            ->orderBy('code')
            ->get();

        return view('teacher.auditoires.index', [
            'auditoires' => $auditoires,
        ]);
    }

    /**
     * Enregistre un nouvel auditoire / promotion.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:auditoires,code'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'code.required' => 'Le code de l\'auditoire est obligatoire (ex: P1A, AP2A).',
            'code.unique' => 'Ce code d\'auditoire existe déjà.',
            'name.required' => 'Le nom complet de la promotion est obligatoire.',
        ]);

        $code = strtoupper(trim((string) $validated['code']));

        Auditoire::create([
            'code' => $code,
            'name' => trim((string) $validated['name']),
            'description' => ! empty($validated['description']) ? trim((string) $validated['description']) : null,
            'is_active' => true,
            'created_by_user_id' => $request->user()->id,
        ]);

        app(WeAdminCacheService::class)->invalidateAuditoires();

        return redirect()->route('teacher.auditoires.index')
            ->with('success', "L'auditoire {$code} a été créé avec succès.");
    }

    /**
     * Met à jour un auditoire existant.
     */
    public function update(Request $request, Auditoire $auditoire): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:auditoires,code,'.$auditoire->id],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $code = strtoupper(trim((string) $validated['code']));
        if ($auditoire->code === 'AP2A' && $code !== 'AP2A') {
            return back()->with('error', 'Le code de l\'auditoire principal AP2A ne peut pas être renommé.');
        }

        $auditoire->update([
            'code' => $code,
            'name' => trim((string) $validated['name']),
            'description' => ! empty($validated['description']) ? trim((string) $validated['description']) : null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        app(WeAdminCacheService::class)->invalidateAuditoires();
        app(WeAdminCacheService::class)->invalidateCourses();

        return redirect()->route('teacher.auditoires.index')
            ->with('success', "L'auditoire {$code} a été mis à jour.");
    }

    /**
     * Supprime un auditoire vide (aucun étudiant, cours, séance ou utilisateur lié).
     */
    public function destroy(Auditoire $auditoire): RedirectResponse
    {
        if ($auditoire->code === 'AP2A') {
            return back()->with('error', 'L\'auditoire principal AP2A ne peut pas être supprimé.');
        }

        $hasRelations = $auditoire->students()->exists()
            || $auditoire->courses()->exists()
            || $auditoire->sessions()->exists()
            || $auditoire->users()->exists();

        if ($hasRelations) {
            return back()->with('error', "Impossible de supprimer {$auditoire->code} : des étudiants, cours ou séances y sont rattachés.");
        }

        $code = $auditoire->code;
        $auditoire->delete();

        app(WeAdminCacheService::class)->invalidateAuditoires();

        return redirect()->route('teacher.auditoires.index')
            ->with('success', "L'auditoire {$code} a été supprimé.");
    }
}
