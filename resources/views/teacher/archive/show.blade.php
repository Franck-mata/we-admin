@extends('layouts.app')

@section('title', 'Fiche de séance - WeAdmin')
@section('page-title', 'Fiche de séance archivée')

@section('content')
<div class="row mb-4">
    <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <a href="{{ route('teacher.sessions.index') }}" class="text-decoration-none small text-muted">
                <i class="bi bi-arrow-left"></i> Retour à la liste des séances
            </a>
            <h4 class="mb-0 fw-bold mt-1">Séance du {{ $session->starts_at->translatedFormat('d F Y') }}</h4>
            <div class="small text-muted">
                {{ $session->course->title }} | {{ $session->starts_at->format('H:i') }} - {{ $session->ends_at->format('H:i') }}
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#archiveManualModal">
                <i class="bi bi-person-plus-fill me-1"></i> Ajouter un étudiant oublié
            </button>
            <a href="{{ route('teacher.exports.session.excel', $session) }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
            </a>
            <a href="{{ route('teacher.exports.session.word', $session) }}" class="btn btn-outline-info btn-sm">
                <i class="bi bi-file-earmark-word me-1"></i> Fiche Word
            </a>
            <a href="{{ route('teacher.exports.session.pdf', $session) }}" class="btn btn-outline-danger btn-sm" target="_blank">
                <i class="bi bi-file-earmark-pdf me-1"></i> Fiche PDF
            </a>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold"><i class="bi bi-person-check me-2"></i>Présences enregistrées ({{ $attendances->where('status', 'confirmed')->count() }} confirmées)</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nom et Prénom</th>
                        <th>Cote /10</th>
                        <th>Heure d'arrivée</th>
                        <th>Origine</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attendances as $att)
                        <tr>
                            <td class="fw-bold">{{ $att->student->full_name }}</td>
                            <td><span class="badge bg-primary fs-6">{{ $att->score }}/10</span></td>
                            <td>{{ $att->arrived_at->format('H:i:s') }}</td>
                            <td>
                                @if($att->source === 'qr') <span class="badge bg-info text-dark">Scan QR</span>
                                @elseif($att->source === 'cp_gate') <span class="badge bg-primary">Arrivée CP</span>
                                @elseif($att->source === 'cp_manual') <span class="badge bg-secondary">Ajout CP</span>
                                @else <span class="badge bg-dark">Titulaire</span>
                                @endif
                            </td>
                            <td>
                                @if($att->status === 'confirmed') <span class="badge bg-success">Confirmé</span>
                                @elseif($att->status === 'pending') <span class="badge bg-warning text-dark">En attente</span>
                                @else <span class="badge bg-danger">Annulé</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                Aucune présence enregistrée pour cette séance.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-danger"><i class="bi bi-person-x me-2"></i>Absents répertoriés ({{ $absents->count() }})</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nom et Prénom</th>
                        <th>Statut</th>
                        <th>Motif de justification</th>
                        <th class="text-end" style="width: 140px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($absents as $ab)
                        <tr>
                            <td class="fw-bold">{{ $ab->full_name }}</td>
                            <td>
                                @if($ab->is_justified)
                                    <span class="badge bg-info text-dark">Absence justifiée{{ $ab->absence_score !== null ? ' · '.$ab->absence_score.'/10' : '' }}</span>
                                @elseif($ab->absence_status === 'pending')
                                    <span class="badge bg-warning text-dark">Alerte en attente</span>
                                @elseif($ab->absence_status === 'rejected')
                                    <span class="badge bg-danger">Alerte refusée (0/10)</span>
                                @else
                                    <span class="badge bg-danger">Non justifiée (0/10)</span>
                                @endif
                            </td>
                            <td class="small text-muted">{{ $ab->justification_reason ?? '-' }}</td>
                            <td class="text-end">
                                @if($ab->is_justified)
                                    <button type="button" class="btn btn-outline-secondary btn-sm remove-justif-btn" 
                                            data-session="{{ $session->id }}" data-student="{{ $ab->id }}">
                                        Retirer
                                    </button>
                                @else
                                    <button type="button" class="btn btn-outline-info btn-sm open-justif-modal" 
                                            data-bs-toggle="modal" data-bs-target="#archiveJustifModal"
                                            data-session="{{ $session->id }}" data-student="{{ $ab->id }}" data-name="{{ $ab->full_name }}">
                                        <i class="bi bi-pencil me-1"></i> Justifier
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">
                                Aucun absent.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Ajout Manuel dans séance passée -->
<div class="modal fade" id="archiveManualModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus text-primary me-2"></i>Ajouter un étudiant à cette séance</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <form id="archive-manual-form">
                <div class="modal-body">
                    <div class="alert alert-info small mb-3">
                        <i class="bi bi-info-circle me-1"></i> La présence sera enregistrée avec le statut <strong>Confirmé</strong> et la cote attribuée pour cette séance passée.
                    </div>

                    <div id="archive-modal-error" class="alert alert-danger small d-none"></div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Nom : <span class="text-danger">*</span></label>
                            <input type="text" id="arc_last_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Postnom :</label>
                            <input type="text" id="arc_middle_name" class="form-control">
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-7">
                            <label class="form-label small fw-bold">Prénom : <span class="text-danger">*</span></label>
                            <input type="text" id="arc_first_name" class="form-control" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-bold">Cote obtenue (/10) : <span class="text-danger">*</span></label>
                            <input type="number" id="arc_score" class="form-control" min="0" max="10" step="0.5" value="10" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Note / Motif de régularisation :</label>
                        <input type="text" id="arc_note" class="form-control" placeholder="Ex: Présent mais omis lors de l'appel">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" id="save-arc-btn" class="btn btn-primary btn-sm">
                        <i class="bi bi-check-circle me-1"></i> Enregistrer et confirmer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Justification d'Absence -->
<div class="modal fade" id="archiveJustifModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-shield-check text-info me-2"></i>Justifier une absence</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <form id="archive-justif-form">
                <input type="hidden" id="arc-justif-student-id">
                <div class="modal-body">
                    <p class="small text-muted mb-3">
                        Étudiant : <strong id="arc-justif-student-name" class="text-dark"></strong><br>
                        L'absence sera marquée comme justifiée et la cote saisie (sur 10) sera intégrée à sa moyenne.
                    </p>

                    <div class="mb-3">
                        <label for="arc-justif-score" class="form-label small fw-bold">Cote obtenue (/10) : <span class="text-danger">*</span></label>
                        <input id="arc-justif-score" type="number" class="form-control" min="0" max="10" step="0.5" placeholder="Ex: 8.5 ou 10" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Motif de la justification : <span class="text-danger">*</span></label>
                        <textarea id="arc-justif-reason" class="form-control" rows="3" placeholder="Ex: Maladie attestée, mission académique, urgence familiale..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-info btn-sm">
                        <i class="bi bi-check2 me-1"></i> Enregistrer la justification
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const sessionId = {{ $session->id }};

    // 1. Ajout manuel
    const arcForm = document.getElementById('archive-manual-form');
    if (arcForm) {
        arcForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const errDiv = document.getElementById('archive-modal-error');
            const saveBtn = document.getElementById('save-arc-btn');
            errDiv.classList.add('d-none');
            saveBtn.disabled = true;

            const scoreVal = document.getElementById('arc_score').value;
            const payload = {
                session_id: sessionId,
                last_name: document.getElementById('arc_last_name').value,
                middle_name: document.getElementById('arc_middle_name').value,
                first_name: document.getElementById('arc_first_name').value,
                score: scoreVal !== '' ? parseFloat(scoreVal) : null,
                note: document.getElementById('arc_note').value,
            };

            fetch('{{ route("api.teacher.attendances.manual") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            })
            .then(res => res.json().then(b => ({ status: res.status, body: b })))
            .then(({ status, body }) => {
                saveBtn.disabled = false;
                if (status === 201 && body.success) {
                    window.location.reload();
                } else {
                    errDiv.textContent = body.message || 'Erreur lors de l\'ajout.';
                    errDiv.classList.remove('d-none');
                }
            })
            .catch(() => {
                saveBtn.disabled = false;
                errDiv.textContent = 'Erreur réseau.';
                errDiv.classList.remove('d-none');
            });
        });
    }

    // 2. Justification - Écouteur standard Bootstrap 5 et fallback au clic
    const justifModalEl = document.getElementById('archiveJustifModal');
    if (justifModalEl) {
        justifModalEl.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            if (!btn) return;
            document.getElementById('arc-justif-student-id').value = btn.getAttribute('data-student') || '';
            document.getElementById('arc-justif-student-name').textContent = btn.getAttribute('data-name') || '';
            document.getElementById('arc-justif-reason').value = '';
            document.getElementById('arc-justif-score').value = '10';
        });
    }

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.open-justif-modal');
        if (!btn) return;

        document.getElementById('arc-justif-student-id').value = btn.getAttribute('data-student') || '';
        document.getElementById('arc-justif-student-name').textContent = btn.getAttribute('data-name') || '';
        document.getElementById('arc-justif-reason').value = '';
        document.getElementById('arc-justif-score').value = '10';

        if (justifModalEl && window.bootstrap && window.bootstrap.Modal) {
            try {
                window.bootstrap.Modal.getOrCreateInstance(justifModalEl).show();
            } catch (err) {
                console.error('Erreur ouverture modal justification:', err);
            }
        }
    });

    const justifForm = document.getElementById('archive-justif-form');
    if (justifForm) {
        justifForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const studentId = document.getElementById('arc-justif-student-id').value;
            const reason = document.getElementById('arc-justif-reason').value;
            const scoreVal = document.getElementById('arc-justif-score').value;
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            fetch(`/api/teacher/sessions/${sessionId}/students/${studentId}/justification`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ 
                    reason: reason, 
                    score: scoreVal !== '' ? parseFloat(scoreVal) : null 
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    if (submitBtn) submitBtn.disabled = false;
                    alert(data.message || 'Erreur lors de la justification.');
                }
            })
            .catch(() => {
                if (submitBtn) submitBtn.disabled = false;
                alert('Erreur réseau lors de la justification.');
            });
        });
    }

    // 3. Retirer justification
    document.querySelectorAll('.remove-justif-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            if (!confirm('Retirer la justification de cette absence ? L\'étudiant sera compté absent non justifié (0/10).')) return;
            const studentId = this.getAttribute('data-student');

            fetch(`/api/teacher/sessions/${sessionId}/students/${studentId}/justification`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                }
            });
        });
    });
});
</script>
@endpush
