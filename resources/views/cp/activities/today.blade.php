@extends('layouts.app')

@section('title', 'Appel Séance d\'Activité - CP - WeAdmin')
@section('page-title', 'Appel d\'Activité en direct')


@section('content')
<div class="row mb-4">
    <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            @if($activeSession)
                <span class="badge bg-success mb-1"><i class="bi bi-broadcast"></i> Séance d'activité en cours</span>
                <h4 class="mb-0 fw-bold">{{ $activeSession->course->title }}</h4>
                <div class="small text-muted">
                    Début : <strong>{{ $activeSession->starts_at->format('H:i') }}</strong> | Fin : <strong>{{ $activeSession->ends_at->format('H:i') }}</strong>
                </div>
            @else
                <span class="badge bg-secondary mb-1">Aucune séance d'activité active</span>
                <h4 class="mb-0 fw-bold text-muted">Prise des présences fermée</h4>
            @endif
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if($activeSession)
                <a href="{{ route('cp.activities.qr') }}" class="btn btn-outline-dark btn-sm" target="_blank">
                    <i class="bi bi-qr-code me-1"></i> Projeter le QR Code
                </a>
                <a href="{{ route('cp.activities.export-pdf', $activeSession) }}" class="btn btn-outline-danger btn-sm" target="_blank">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Liste PDF
                </a>
                <a href="{{ route('cp.activities.export-word', $activeSession) }}" class="btn btn-outline-info btn-sm">
                    <i class="bi bi-file-earmark-word me-1"></i> Liste Word
                </a>
                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#activityManualAddModal">
                    <i class="bi bi-person-plus-fill me-1"></i> Ajout manuel
                </button>
                <button type="button" id="bulk-confirm-btn" class="btn btn-success btn-sm">
                    <i class="bi bi-check-all me-1"></i> Tout confirmer
                </button>
                <form action="{{ route('cp.activities.close', $activeSession) }}" method="POST" onsubmit="return confirm('Clôturer définitivement l\'appel de cette activité ?');">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="bulk_confirm_first" value="1">
                    <button type="submit" class="btn btn-danger btn-sm">
                        <i class="bi bi-stop-circle me-1"></i> Clôturer l'appel
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold"><i class="bi bi-person-check me-2"></i>Scans & Présences enregistrées (<span id="count-span">{{ $attendances->count() }}</span>)</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nom</th>
                        <th>Postnom</th>
                        <th>Prénom</th>
                        <th>Cote obtenue</th>
                        <th>Heure d'arrivée</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody id="attendances-tbody">
                    @forelse($attendances as $att)
                        <tr>
                            <td class="fw-bold">{{ $att->student->last_name }}</td>
                            <td>{{ $att->student->middle_name ?? '-' }}</td>
                            <td>{{ $att->student->first_name }}</td>
                            <td><span class="badge bg-light text-dark border fs-6">{{ $att->score }}/10</span></td>
                            <td class="small text-muted">{{ $att->arrived_at->format('H:i:s') }}</td>
                            <td>
                                @if($att->status === 'confirmed')
                                    <span class="badge bg-success">Confirmé</span>
                                @elseif($att->status === 'pending')
                                    <span class="badge bg-warning text-dark">En attente</span>
                                @else
                                    <span class="badge bg-danger">Annulé</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary"></i>
                                Aucun scan enregistré pour cette activité pour le moment.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@if($activeSession)
<!-- Modal Ajout Manuel sur Activité -->
<div class="modal fade" id="activityManualAddModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Ajout manuel à l'activité</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <form id="activity-manual-form">
                <div class="modal-body">
                    <div id="activity-manual-error" class="alert alert-danger small d-none"></div>
                    <div class="mb-3 position-relative">
                        <label class="form-label small fw-bold text-primary">
                            <i class="bi bi-search me-1"></i> Recherche rapide de l'étudiant :
                        </label>
                        <input type="text" id="act-student-fast-search" class="form-control border-primary" placeholder="Tapez un nom, postnom ou prénom..." autocomplete="off">
                        <div id="act-student-search-results" class="list-group position-absolute w-100 shadow-sm d-none" style="z-index: 1060; max-height: 220px; overflow-y: auto;"></div>
                        <div class="form-text small">Sélectionnez un étudiant dans la liste pour pré-remplir ses noms.</div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Nom <span class="text-danger">*</span></label>
                        <input type="text" id="act_last_name" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Postnom</label>
                        <input type="text" id="act_middle_name" class="form-control">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Prénom <span class="text-danger">*</span></label>
                        <input type="text" id="act_first_name" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Cote (/10, optionnel)</label>
                        <input type="number" step="0.5" min="0" max="10" id="act_score" class="form-control" placeholder="Calcul auto si vide">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary btn-sm" id="btn-save-act-manual">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const bulkConfirmBtn = document.getElementById('bulk-confirm-btn');
    const manualForm = document.getElementById('activity-manual-form');

    const actSearchInput = document.getElementById('act-student-fast-search');
    const actSearchResults = document.getElementById('act-student-search-results');
    const actLastInput = document.getElementById('act_last_name');
    const actMiddleInput = document.getElementById('act_middle_name');
    const actFirstInput = document.getElementById('act_first_name');
    let actSearchTimer = null;

    if (actSearchInput && actSearchResults) {
        actSearchInput.addEventListener('input', function () {
            const q = actSearchInput.value.trim();
            clearTimeout(actSearchTimer);
            if (q.length < 2) {
                actSearchResults.innerHTML = '';
                actSearchResults.classList.add('d-none');
                return;
            }
            actSearchTimer = setTimeout(() => {
                fetch('{{ route("api.cp.students.search") }}?q=' + encodeURIComponent(q), {
                    headers: { 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(items => {
                    actSearchResults.innerHTML = '';
                    if (!Array.isArray(items) || items.length === 0) {
                        const emptyItem = document.createElement('div');
                        emptyItem.className = 'list-group-item small text-muted';
                        emptyItem.textContent = 'Aucun étudiant trouvé dans votre auditoire.';
                        actSearchResults.appendChild(emptyItem);
                    } else {
                        items.forEach(item => {
                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'list-group-item list-group-item-action py-2 text-start';

                            const title = document.createElement('div');
                            title.className = 'fw-bold small';
                            title.textContent = item.full_name;
                            btn.appendChild(title);

                            const meta = document.createElement('div');
                            meta.className = 'text-muted';
                            meta.style.fontSize = '0.75rem';
                            meta.textContent = (item.auditoire_code ? item.auditoire_code + ' • ' : '') + (item.email || '');
                            btn.appendChild(meta);

                            btn.addEventListener('click', function () {
                                actLastInput.value = item.last_name || '';
                                actMiddleInput.value = item.middle_name || '';
                                actFirstInput.value = item.first_name || '';
                                actSearchInput.value = item.full_name || '';
                                actSearchResults.classList.add('d-none');
                            });
                            actSearchResults.appendChild(btn);
                        });
                    }
                    actSearchResults.classList.remove('d-none');
                })
                .catch(() => {
                    actSearchResults.classList.add('d-none');
                });
            }, 200);
        });

        document.addEventListener('click', function (e) {
            if (!actSearchInput.contains(e.target) && !actSearchResults.contains(e.target)) {
                actSearchResults.classList.add('d-none');
            }
        });
    }

    if (manualForm) {
        manualForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const btn = document.getElementById('btn-save-act-manual');
            const errBox = document.getElementById('activity-manual-error');
            btn.disabled = true;
            errBox.classList.add('d-none');

            fetch('{{ route("api.cp.attendances.manual") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    session_id: {{ $activeSession ? $activeSession->id : 'null' }},
                    last_name: document.getElementById('act_last_name').value,
                    middle_name: document.getElementById('act_middle_name').value || null,
                    first_name: document.getElementById('act_first_name').value,
                    score: document.getElementById('act_score').value || null
                })
            })
            .then(res => res.json().then(data => ({ ok: res.ok, data })))
            .then(({ ok, data }) => {
                btn.disabled = false;
                if (ok && data.success) {
                    window.location.reload();
                } else {
                    errBox.textContent = data.message || 'Erreur lors de l\'ajout.';
                    errBox.classList.remove('d-none');
                }
            })
            .catch(() => {
                btn.disabled = false;
                errBox.textContent = 'Erreur réseau.';
                errBox.classList.remove('d-none');
            });
        });
    }

    if (bulkConfirmBtn) {
        bulkConfirmBtn.addEventListener('click', function () {
            if (!confirm('Confirmer tous les scans actuellement en attente pour cette activité ?')) return;
            bulkConfirmBtn.disabled = true;

            fetch('{{ $activeSession ? route("cp.activities.bulk-confirm", $activeSession) : "#" }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                bulkConfirmBtn.disabled = false;
                if (data.success) {
                    window.location.reload();
                }
            })
            .catch(() => { bulkConfirmBtn.disabled = false; });
        });
    }
});
</script>
@endpush
