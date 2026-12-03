@extends('layouts.app')

@section('title', 'Quarantaine Doublons & Fantômes - WeAdmin')
@section('page-title', 'Étudiants fantômes & Doublons')

@section('content')
<div class="row mb-4">
    <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <a href="{{ route('teacher.students.index') }}" class="text-decoration-none small text-muted">
                <i class="bi bi-arrow-left"></i> Retour à la liste officielle
            </a>
            <h4 class="mb-0 fw-bold mt-1"><i class="bi bi-shield-exclamation text-warning me-2"></i>Table de quarantaine</h4>
            <div class="small text-muted">
                Les profils placés ici sont exclus des classements, listes d'appel et exports jusqu'à fusion, restauration ou suppression définitive.
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <form method="POST" action="{{ route('teacher.students.quarantine.detect') }}" class="d-inline">
                @csrf
                @if(!empty($selectedAuditoireId))
                    <input type="hidden" name="auditoire_id" value="{{ $selectedAuditoireId }}">
                @endif
                <button type="submit" class="btn btn-warning btn-sm fw-semibold">
                    <i class="bi bi-search me-1"></i> Lancer la détection automatique
                </button>
            </form>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h6 class="mb-0 fw-bold">Profils en quarantaine ({{ $quarantines->total() }})</h6>
        <form method="GET" action="{{ route('teacher.students.quarantine.index') }}" class="d-flex align-items-center gap-2">
            <select name="auditoire_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Tous les auditoires</option>
                @foreach($auditoires as $aud)
                    <option value="{{ $aud->id }}" @selected(($selectedAuditoireId ?? null) === $aud->id)>{{ $aud->code }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Étudiant suspect</th>
                        <th>Auditoire</th>
                        <th>Motif</th>
                        <th>Correspondance suggérée</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($quarantines as $q)
                        <tr>
                            <td>
                                <div class="fw-bold">{{ $q->student_name_snapshot }}</div>
                                @if($q->student_email_snapshot)
                                    <div class="small text-muted">{{ $q->student_email_snapshot }}</div>
                                @endif
                                @if($q->notes)
                                    <div class="small text-muted">{{ $q->notes }}</div>
                                @endif
                            </td>
                            <td><span class="badge bg-secondary">{{ $q->auditoire?->code ?? 'AP2A' }}</span></td>
                            <td>
                                @php
                                    $reasonLabel = match($q->reason) {
                                        'exact_name_key' => 'Nom identique (Doublon)',
                                        'swapped_tokens' => 'Nom inversé (Doublon)',
                                        'partial_match' => 'Correspondance partielle',
                                        'phantom_orphan_sheet' => 'Fiche fantôme sans compte',
                                        'phantom_no_activity' => 'Compte fantôme sans présence',
                                        default => 'Quarantaine manuelle',
                                    };
                                @endphp
                                <span class="badge bg-warning text-dark">{{ $reasonLabel }}</span>
                            </td>
                            <td>
                                @if($q->matchedStudent)
                                    <span class="fw-semibold text-primary">{{ $q->matchedStudent->full_name }}</span>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-flex flex-wrap justify-content-end gap-1">
                                    @if($q->student)
                                        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#mergeModal{{ $q->id }}" title="Fusionner vers le compte principal">
                                            <i class="bi bi-intersect"></i> Fusionner
                                        </button>
                                    @endif

                                    <form method="POST" action="{{ route('teacher.students.quarantine.restore', $q) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-success btn-sm" title="Restaurer dans la liste officielle">
                                            <i class="bi bi-arrow-counterclockwise"></i> Restaurer
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('teacher.students.quarantine.destroy', $q) }}" class="d-inline" onsubmit="return confirm('Supprimer définitivement ce profil ?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Supprimer définitivement">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>

                                @if($q->student)
                                    <div class="modal fade text-start" id="mergeModal{{ $q->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog">
                                            <form method="POST" action="{{ route('teacher.students.quarantine.merge', $q) }}">
                                                @csrf
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title fw-bold">Fusionner le doublon</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p class="small text-muted">
                                                            Toutes les présences, justifications et commandes de <strong>{{ $q->student_name_snapshot }}</strong> seront transférées vers le compte principal choisi, puis la doublure sera supprimée.
                                                        </p>
                                                        <label class="form-label small fw-bold">Compte principal cible :</label>
                                                        <select name="primary_student_id" class="form-select" required>
                                                            @foreach($activeStudents as $act)
                                                                <option value="{{ $act->id }}" @selected($q->matched_student_id === $act->id)>
                                                                    {{ $act->full_name }} ({{ $act->auditoire?->code ?? 'AP2A' }})
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                                                        <button type="submit" class="btn btn-primary btn-sm">Confirmer la fusion</button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="bi bi-check-circle fs-2 d-block mb-2 text-success"></i>
                                Aucun étudiant en quarantaine pour le moment.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($quarantines->hasPages())
        <div class="card-footer bg-white">
            {{ $quarantines->links() }}
        </div>
    @endif
</div>
@endsection
