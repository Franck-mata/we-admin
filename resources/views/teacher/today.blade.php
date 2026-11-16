@extends('layouts.app')

@section('title', 'Appel nominal d\'aujourd\'hui - WeAdmin')
@section('page-title', 'Appel nominal en direct')

@section('sidebar-menu')
    <li class="nav-item">
        <a href="{{ route('teacher.dashboard') }}" class="nav-link">
            <i class="bi bi-speedometer2"></i> Tableau de bord
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.today') }}" class="nav-link active">
            <i class="bi bi-calendar-check"></i> Appel d'aujourd'hui
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.sessions.index') }}" class="nav-link">
            <i class="bi bi-clock-history"></i> Séances
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.students.index') }}" class="nav-link">
            <i class="bi bi-mortarboard-fill"></i> Liste des étudiants
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.cp-accounts.index') }}" class="nav-link">
            <i class="bi bi-people-fill"></i> Comptes CP / CPA
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.settings.edit') }}" class="nav-link">
            <i class="bi bi-gear-fill"></i> Réglages du cours
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.exports.index') }}" class="nav-link">
            <i class="bi bi-file-earmark-spreadsheet-fill"></i> Exports
        </a>
    </li>
@endsection

@section('content')
<div class="row mb-4">
    <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            @if($activeSession)
                @if($activeSession->effective_status === 'open')
                    <span class="badge bg-success mb-1"><i class="bi bi-broadcast"></i> Séance active</span>
                @elseif($activeSession->effective_status === 'awaiting_close')
                    <span class="badge bg-warning text-dark mb-1"><i class="bi bi-hourglass-split"></i> Appel à clôturer</span>
                @elseif($activeSession->effective_status === 'closed')
                    <span class="badge bg-dark mb-1"><i class="bi bi-check-circle"></i> Séance clôturée</span>
                @else
                    <span class="badge bg-secondary mb-1">Séance annulée</span>
                @endif
                <h4 class="mb-0 fw-bold">{{ $activeSession->course->title }}</h4>
                <div class="small text-muted">
                    Début : <strong>{{ $activeSession->starts_at->format('H:i') }}</strong> | Fin : <strong>{{ $activeSession->ends_at->format('H:i') }}</strong>
                </div>
                @if(in_array($activeSession->effective_status, ['open', 'awaiting_close'], true))
                    <div class="small text-muted mt-1">Les présences et absences seront comptabilisées après la clôture de l’appel.</div>
                @endif
            @else
                <span class="badge bg-secondary mb-1">Aucune séance active</span>
                <h4 class="mb-0 fw-bold text-muted">Prise des présences fermée</h4>
            @endif
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('teacher.absence-alerts.index') }}" class="btn btn-outline-primary btn-sm">
                Alertes d’absence ({{ $pendingAbsenceAlertsCount }})
            </a>
            @if($activeSession && in_array($activeSession->effective_status, ['open', 'awaiting_close'], true))
                <button type="button" id="bulk-confirm-btn" class="btn btn-success btn-sm">
                    <i class="bi bi-check-all me-1"></i> Tout confirmer
                </button>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#teacherManualModal">
                    <i class="bi bi-person-plus-fill me-1"></i> Ajout manuel
                </button>
                <form action="{{ route('teacher.sessions.close', $activeSession) }}" method="POST" onsubmit="return confirm('Clôturer l’appel et comptabiliser les présences et absences ?');">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-danger btn-sm">
                        <i class="bi bi-stop-circle me-1"></i> Clôturer l’appel
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>

<!-- Onglets : Présences enregistrées / Absents (Section 4.1) -->
<ul class="nav nav-tabs mb-3" id="attendanceTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active fw-bold" id="attendances-tab" data-bs-toggle="tab" data-bs-target="#attendances-pane" type="button" role="tab">
            <i class="bi bi-person-check-fill me-1"></i> Scans & Présences (<span id="attendances-count">{{ $attendances->count() }}</span>)
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link fw-bold text-danger" id="absents-tab" data-bs-toggle="tab" data-bs-target="#absents-pane" type="button" role="tab">
            <i class="bi bi-person-x-fill me-1"></i> Absents du jour (<span id="absents-count">{{ $absents->count() }}</span>)
        </button>
    </li>
</ul>

<div class="tab-content" id="attendanceTabsContent">
    <!-- Onglet 1 : Présences & Scans -->
    <div class="tab-pane fade show active" id="attendances-pane" role="tabpanel">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <span class="small text-muted fw-bold">Filtre :</span>
                    <select id="status-filter" class="form-select form-select-sm" style="width: auto;">
                        <option value="all">Tous les scans</option>
                        <option value="pending">En attente uniquement</option>
                        <option value="confirmed">Confirmés uniquement</option>
                        <option value="cancelled">Annulés uniquement</option>
                    </select>
                </div>
                <div class="small text-muted">
                    <span class="badge bg-light text-dark border" id="polling-status">
                        <i class="bi bi-arrow-repeat spin me-1"></i> En direct (10s)
                    </span>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <!-- Ordre des colonnes strictement conforme à Section 4.1 :
                         Nom | Postnom | Prénom | Cote obtenue | Date et heure exactes du scan | Origine | Confirmation -->
                    <table class="table table-hover align-middle mb-0" id="attendances-table">
                        <thead class="table-light">
                            <tr>
                                <th>Nom</th>
                                <th>Postnom</th>
                                <th>Prénom</th>
                                <th>Cote obtenue</th>
                                <th>Date et heure exactes</th>
                                <th>Origine</th>
                                <th class="text-center" style="width: 140px;">Confirmation</th>
                            </tr>
                        </thead>
                        <tbody id="attendances-tbody">
                            @forelse($attendances as $att)
                                @php
                                    $st = $att->student;
                                    $role = $st->user?->role;
                                    $isNew = $st->enrolled_at === null;
                                @endphp
                                <tr data-id="{{ $att->id }}" data-status="{{ $att->status }}" class="attendance-row">
                                    <td class="fw-bold">
                                        {{ $st->last_name }}
                                        @if($isNew)
                                            <span class="badge bg-info text-dark ms-1">Nouveau</span>
                                        @endif
                                        @if(in_array($role, ['cp', 'cpa']))
                                            <span class="badge bg-secondary ms-1">{{ strtoupper($role) }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $st->middle_name ?? '-' }}</td>
                                    <td>{{ $st->first_name }}</td>
                                    <td>
                                        <span class="badge bg-light text-dark border fs-6 score-badge">{{ $att->score }}/10</span>
                                    </td>
                                    <td class="small text-muted">{{ $att->arrived_at->format('d/m/Y H:i:s') }}</td>
                                    <td>
                                        @if($att->source === 'qr')
                                            <span class="badge bg-info text-dark"><i class="bi bi-qr-code"></i> Scan QR</span>
                                        @elseif($att->source === 'cp_gate')
                                            <span class="badge bg-primary" title="Arrivée du CP/CPA (position vérifiée)"><i class="bi bi-geo-alt"></i> Arrivée CP/CPA</span>
                                        @elseif($att->source === 'cp_manual')
                                            <span class="badge bg-secondary" title="Ajouté par le CP"><i class="bi bi-hand-index"></i> Ajout CP ({{ $att->addedByUser?->last_name }})</span>
                                        @else
                                            <span class="badge bg-dark"><i class="bi bi-mortarboard"></i> Titulaire</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="form-check form-switch d-inline-block">
                                            <input class="form-check-input attendance-checkbox" type="checkbox" role="switch"
                                                   data-id="{{ $att->id }}" 
                                                   @checked($att->status === 'confirmed')
                                                   style="cursor: pointer; width: 2.5em; height: 1.3em;">
                                        </div>
                                        <div class="status-label mt-1">
                                            @if($att->status === 'confirmed')
                                                <span class="badge bg-success">Confirmé</span>
                                            @elseif($att->status === 'pending')
                                                <span class="badge bg-warning text-dark">En attente</span>
                                            @else
                                                <span class="badge bg-danger">Annulé</span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr id="no-attendance-row">
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary"></i>
                                        Aucun scan enregistré pour le moment.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Onglet 2 : Absents du jour (RM-19) -->
    <div class="tab-pane fade" id="absents-pane" role="tabpanel">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="bi bi-person-x text-danger me-2"></i>Étudiants inscrits sans présence confirmée</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Nom et Prénom</th>
                                <th>Statut d'absence</th>
                                <th>Motif de justification</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($absents as $absent)
                                <tr>
                                    <td class="fw-bold">{{ $absent->full_name }}</td>
                                    <td>
                                        @if($absent->absence_status === 'pending')
                                            <span class="badge bg-warning text-dark">Alerte en attente</span>
                                        @elseif($absent->is_justified)
                                            <span class="badge bg-info text-dark">Absence justifiée{{ $absent->absence_score !== null ? ' · '.$absent->absence_score.'/10' : '' }}</span>
                                        @elseif($absent->absence_status === 'rejected')
                                            <span class="badge bg-danger">Alerte refusée · 0/10</span>
                                        @else
                                            <span class="badge bg-danger">Non justifiée · 0/10</span>
                                        @endif
                                    </td>
                                    <td class="small text-muted">
                                        {{ $absent->justification_reason ?? '-' }}
                                    </td>
                                    <td class="text-end">
                                        @if($activeSession)
                                            @if($absent->absence_status === 'pending')
                                                <div class="d-inline-flex flex-wrap justify-content-end gap-1 align-items-center">
                                                    <input type="number" class="form-control form-control-sm absence-score-input" min="0" max="10" step="0.1" placeholder="Note /10" aria-label="Note facultative" style="width: 90px;">
                                                    <button type="button" class="btn btn-success btn-sm review-alert-btn"
                                                        data-url="{{ route('api.teacher.sessions.absence-alert.update', [$activeSession, $absent]) }}" data-decision="justified">
                                                        Accepter
                                                    </button>
                                                    <button type="button" class="btn btn-outline-danger btn-sm review-alert-btn"
                                                        data-url="{{ route('api.teacher.sessions.absence-alert.update', [$activeSession, $absent]) }}" data-decision="rejected">
                                                        Refuser
                                                    </button>
                                                </div>
                                            @elseif($absent->is_justified)
                                                <button type="button" class="btn btn-outline-secondary btn-sm remove-justif-btn" 
                                                        data-session="{{ $activeSession->id }}" data-student="{{ $absent->id }}">
                                                    Retirer justification
                                                </button>
                                            @else
                                                <button type="button" class="btn btn-outline-info btn-sm open-justif-modal" 
                                                        data-session="{{ $activeSession->id }}" data-student="{{ $absent->id }}" data-name="{{ $absent->full_name }}">
                                                    <i class="bi bi-pencil me-1"></i> Justifier
                                                </button>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">
                                        Aucun absent répertorié. Tous les étudiants inscrits ont répondu à l'appel !
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Ajout Manuel par le Titulaire (RM-06, RM-17) -->
@if($activeSession)
<div class="modal fade" id="teacherManualModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus text-primary me-2"></i>Ajout manuel d'une présence</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <form id="teacher-manual-form">
                <div class="modal-body">
                    <div class="alert alert-info small mb-3">
                        <i class="bi bi-info-circle me-1"></i> La présence sera créée avec le statut <strong>Confirmé</strong> et la cote calculée selon l'<strong>heure actuelle du serveur</strong> (RM-06).
                    </div>

                    <div id="teacher-modal-error" class="alert alert-danger small d-none"></div>

                    <!-- Autocomplete / Anti-doublon (RM-17) -->
                    <div class="mb-3 position-relative">
                        <label class="form-label small fw-bold">Recherche rapide d'un étudiant existant :</label>
                        <input type="text" id="student-search-input" class="form-control" placeholder="Tapez les premières lettres du nom...">
                        <div id="search-results-dropdown" class="list-group position-absolute w-100 shadow-sm d-none" style="z-index: 1050; max-height: 180px; overflow-y: auto;"></div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Nom :</label>
                            <input type="text" id="tm_last_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Postnom :</label>
                            <input type="text" id="tm_middle_name" class="form-control">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Prénom :</label>
                        <input type="text" id="tm_first_name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Note / Motif de l'ajout manuel :</label>
                        <input type="text" id="tm_note" class="form-control" placeholder="Ex: Problème de batterie, autorisé par le titulaire">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" id="save-tm-btn" class="btn btn-primary btn-sm">
                        <i class="bi bi-check-circle me-1"></i> Valider la présence
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Justification d'Absence (RM-19) -->
<div class="modal fade" id="justifModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-shield-check text-info me-2"></i>Justifier une absence</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <form id="justif-form">
                <input type="hidden" id="justif-session-id">
                <input type="hidden" id="justif-student-id">
                <div class="modal-body">
                    <p class="small text-muted mb-3">
                        Étudiant : <strong id="justif-student-name" class="text-dark"></strong><br>
                        L'absence justifiée reste une absence, mais une note facultative sur 10 sera intégrée à la moyenne.
                    </p>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Motif obligatoire de la justification :</label>
                        <textarea id="justif-reason" class="form-control" rows="3" placeholder="Ex: Maladie attestée, mission académique, urgence familiale justifiée..." required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="justif-score" class="form-label small fw-bold">Note facultative /10 :</label>
                        <input id="justif-score" type="number" class="form-control" min="0" max="10" step="0.1">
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
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const tableBody = document.getElementById('attendances-tbody');
    const statusFilter = document.getElementById('status-filter');
    const bulkConfirmBtn = document.getElementById('bulk-confirm-btn');
    const pollingStatus = document.getElementById('polling-status');

    let isPollingPaused = false;
    let lastPollingTimestamp = '{{ now()->toISOString() }}';

    // Section 6.6 : Pause du polling quand l'onglet est masqué
    document.addEventListener('visibilitychange', function () {
        isPollingPaused = document.hidden;
        if (pollingStatus) {
            pollingStatus.className = isPollingPaused ? 'badge bg-secondary' : 'badge bg-light text-dark border';
            pollingStatus.innerHTML = isPollingPaused ? '<i class="bi bi-pause"></i> En pause' : '<i class="bi bi-arrow-repeat spin me-1"></i> En direct (10s)';
        }
    });

    // 1. Gestion des cases à cocher de confirmation (Section 6.3)
    tableBody.addEventListener('change', function (e) {
        if (!e.target.classList.contains('attendance-checkbox')) return;

        const checkbox = e.target;
        const attendanceId = checkbox.getAttribute('data-id');
        const newStatus = checkbox.checked ? 'confirmed' : 'cancelled';
        const row = checkbox.closest('tr');
        const labelDiv = row.querySelector('.status-label');

        checkbox.disabled = true;

        fetch(`/api/teacher/attendances/${attendanceId}`, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ status: newStatus })
        })
        .then(res => res.json())
        .then(data => {
            checkbox.disabled = false;
            if (data.success) {
                row.setAttribute('data-status', newStatus);
                if (newStatus === 'confirmed') {
                    labelDiv.innerHTML = '<span class="badge bg-success">Confirmé</span>';
                } else {
                    labelDiv.innerHTML = '<span class="badge bg-danger">Annulé</span>';
                }
            } else {
                checkbox.checked = !checkbox.checked; // Annule
            }
        })
        .catch(() => {
            checkbox.disabled = false;
            checkbox.checked = !checkbox.checked;
        });
    });

    // 2. Filtre par statut
    statusFilter.addEventListener('change', function () {
        const val = this.value;
        const rows = document.querySelectorAll('.attendance-row');
        rows.forEach(r => {
            if (val === 'all' || r.getAttribute('data-status') === val) {
                r.classList.remove('d-none');
            } else {
                r.classList.add('d-none');
            }
        });
    });

    // 3. Tout confirmer
    if (bulkConfirmBtn) {
        bulkConfirmBtn.addEventListener('click', function () {
            if (!confirm('Confirmer tous les scans actuellement en attente ?')) return;
            bulkConfirmBtn.disabled = true;

            fetch('{{ route("api.teacher.attendances.bulk") }}', {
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

    // 4. Polling toutes les 10 secondes (Section 6.6)
    setInterval(function () {
        if (isPollingPaused) return;

        fetch(`{{ route("api.teacher.today") }}?since=${encodeURIComponent(lastPollingTimestamp)}`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(res => res.json())
        .then(data => {
            if (data.server_time) {
                lastPollingTimestamp = data.server_time;
            }
            if (data.attendances && data.attendances.length > 0) {
                // Rechargement fluide si nouveaux scans arrivés
                window.location.reload();
            }
        })
        .catch(() => {});
    }, 10000);

    // 5. Recherche anti-doublon à l'ajout manuel (RM-17)
    const searchInput = document.getElementById('student-search-input');
    const searchDropdown = document.getElementById('search-results-dropdown');
    if (searchInput) {
        let debounceTimer;
        searchInput.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            const q = this.value.trim();
            if (q.length < 2) {
                searchDropdown.classList.add('d-none');
                return;
            }

            debounceTimer = setTimeout(() => {
                fetch(`/api/teacher/students/search?q=${encodeURIComponent(q)}`)
                    .then(res => res.json())
                    .then(results => {
                        searchDropdown.innerHTML = '';
                        if (results.length === 0) {
                            searchDropdown.classList.add('d-none');
                            return;
                        }
                        results.forEach(st => {
                            const a = document.createElement('a');
                            a.href = '#';
                            a.className = 'list-group-item list-group-item-action small py-2';
                            a.innerHTML = `<strong>${st.full_name}</strong> <span class="badge bg-light text-dark border ms-1">${st.is_enrolled ? 'Inscrit' : 'Non inscrit'}</span>`;
                            a.addEventListener('click', function (e) {
                                e.preventDefault();
                                document.getElementById('tm_last_name').value = st.last_name;
                                document.getElementById('tm_middle_name').value = st.middle_name || '';
                                document.getElementById('tm_first_name').value = st.first_name;
                                searchDropdown.classList.add('d-none');
                            });
                            searchDropdown.appendChild(a);
                        });
                        searchDropdown.classList.remove('d-none');
                    });
            }, 300);
        });
    }

    // 6. Soumission ajout manuel titulaire
    const tmForm = document.getElementById('teacher-manual-form');
    if (tmForm) {
        tmForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const errDiv = document.getElementById('teacher-modal-error');
            const saveBtn = document.getElementById('save-tm-btn');
            errDiv.classList.add('d-none');
            saveBtn.disabled = true;

            const payload = {
                last_name: document.getElementById('tm_last_name').value,
                middle_name: document.getElementById('tm_middle_name').value,
                first_name: document.getElementById('tm_first_name').value,
                note: document.getElementById('tm_note').value,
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

    // 7. Modal Justification d'absence (RM-19)
    document.querySelectorAll('.open-justif-modal').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('justif-session-id').value = this.getAttribute('data-session');
            document.getElementById('justif-student-id').value = this.getAttribute('data-student');
            document.getElementById('justif-student-name').textContent = this.getAttribute('data-name');
            document.getElementById('justif-reason').value = '';
            document.getElementById('justif-score').value = '';
            new bootstrap.Modal(document.getElementById('justifModal')).show();
        });
    });

    const justifForm = document.getElementById('justif-form');
    if (justifForm) {
        justifForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const sessionId = document.getElementById('justif-session-id').value;
            const studentId = document.getElementById('justif-student-id').value;
            const reason = document.getElementById('justif-reason').value;
            const score = document.getElementById('justif-score').value;

            fetch(`/api/teacher/sessions/${sessionId}/students/${studentId}/justification`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ reason: reason, score: score === '' ? null : score })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                }
            });
        });
    }

    document.querySelectorAll('.review-alert-btn').forEach((button) => {
        button.addEventListener('click', async () => {
            const row = button.closest('tr');
            const score = row.querySelector('.absence-score-input').value;
            button.disabled = true;

            try {
                const response = await fetch(button.dataset.url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        decision: button.dataset.decision,
                        score: button.dataset.decision === 'justified' && score !== '' ? score : null,
                    }),
                });
                const result = await response.json();

                if (! response.ok) {
                    throw new Error(result.message || 'Impossible de traiter cette alerte.');
                }

                window.location.reload();
            } catch (error) {
                window.alert(error.message || 'Erreur réseau. Réessayez.');
                button.disabled = false;
            }
        });
    });

    // 8. Retirer justification
    document.querySelectorAll('.remove-justif-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            if (!confirm('Retirer la justification de cette absence ? L\'étudiant sera compté absent non justifié (0/10).')) return;
            const sessionId = this.getAttribute('data-session');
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
