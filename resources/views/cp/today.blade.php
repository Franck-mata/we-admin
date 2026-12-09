@extends('layouts.app')

@section('title', 'Scans d\'aujourd\'hui - CP - WeAdmin')
@section('page-title', 'Scans de la séance en direct')


@section('content')
<div class="row mb-4">
    <div class="col-12 d-flex justify-content-between align-items-center">
        <div>
            @if($activeSession)
                <span class="badge bg-success mb-1">Séance active</span>
                <h5 class="mb-0 fw-bold">{{ $activeSession->course->title }}</h5>
            @else
                <span class="badge bg-secondary mb-1">Aucune séance active</span>
                <h5 class="mb-0 fw-bold text-muted">Prise des présences fermée</h5>
            @endif
        </div>
        @if($activeSession)
            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#manualAddModal">
                <i class="bi bi-person-plus-fill me-1"></i> Ajout manuel d'un étudiant
            </button>
        @endif
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold"><i class="bi bi-list-columns-reverse me-2"></i>Liste des présences enregistrées (Lecture seule)</h6>
        <span class="badge bg-light text-dark border">{{ $attendances->count() }} étudiant(s)</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>N°</th>
                        <th>Nom</th>
                        <th>Postnom</th>
                        <th>Prénom</th>
                        <th>Heure d'arrivée</th>
                        <th>Cote estimée</th>
                        <th>Origine</th>
                        <th>Statut (Validation titulaire)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attendances as $index => $att)
                        <tr>
                            <td class="text-muted small">{{ $index + 1 }}</td>
                            <td class="fw-bold">{{ $att->student->last_name }}</td>
                            <td>{{ $att->student->middle_name ?? '-' }}</td>
                            <td>{{ $att->student->first_name }}</td>
                            <td>{{ $att->arrived_at->format('H:i:s') }}</td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $att->score }}/10</span>
                            </td>
                            <td>
                                @if($att->source === 'qr')
                                    <span class="badge bg-info text-dark"><i class="bi bi-qr-code"></i> Scan QR</span>
                                @elseif($att->source === 'cp_gate')
                                    <span class="badge bg-primary"><i class="bi bi-geo-alt"></i> Arrivée CP</span>
                                @elseif($att->source === 'cp_manual')
                                    <span class="badge bg-secondary"><i class="bi bi-hand-index"></i> Ajout CP</span>
                                @else
                                    <span class="badge bg-dark"><i class="bi bi-mortarboard"></i> Titulaire</span>
                                @endif
                            </td>
                            <td>
                                @if($att->status === 'confirmed')
                                    <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Confirmé</span>
                                @elseif($att->status === 'pending')
                                    <span class="badge bg-warning text-dark"><i class="bi bi-hourglass me-1"></i>En attente</span>
                                @else
                                    <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Annulé</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary"></i>
                                Aucun scan enregistré pour cette séance.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Ajout Manuel par le CP (RM-06, RM-17) -->
@if($activeSession)
<div class="modal fade" id="manualAddModal" tabindex="-1" aria-labelledby="manualAddModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="manualAddModalLabel">
                    <i class="bi bi-person-plus text-primary me-1"></i> Ajouter manuellement un étudiant
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <form id="cp-manual-form">
                <div class="modal-body">
                    <div class="alert alert-info small mb-3">
                        <i class="bi bi-info-circle me-1"></i> Cette présence sera créée avec le statut <strong>En attente</strong> et la mention de votre ajout (RM-06). Le titulaire la confirmera lors de l'appel.
                    </div>

                    <div id="modal-error" class="alert alert-danger small d-none"></div>
                    <div id="modal-success" class="alert alert-success small d-none"></div>

                    <div class="mb-3 position-relative">
                        <label class="form-label small fw-bold text-primary">
                            <i class="bi bi-search me-1"></i> Recherche rapide de l'étudiant :
                        </label>
                        <input type="text" id="cp-student-fast-search" class="form-control border-primary" placeholder="Tapez un nom, postnom ou prénom..." autocomplete="off">
                        <div id="cp-student-search-results" class="list-group position-absolute w-100 shadow-sm d-none" style="z-index: 1060; max-height: 220px; overflow-y: auto;"></div>
                        <div class="form-text small">Sélectionnez un étudiant dans les suggestions pour remplir automatiquement les champs.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nom :</label>
                        <input type="text" name="last_name" id="manual_last_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Postnom :</label>
                        <input type="text" name="middle_name" id="manual_middle_name" class="form-control">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-5">
                            <label class="form-label small fw-bold">Prénom :</label>
                            <input type="text" name="first_name" id="manual_first_name" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Heure d'arrivée :</label>
                            <input type="time" name="arrived_at" id="manual_arrived_at" class="form-control" value="{{ now(config('app.timezone'))->format('H:i') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Cote /10 :</label>
                            <input type="number" name="score" id="manual_score" class="form-control" min="0" max="10" step="0.5" placeholder="Auto">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" id="save-manual-btn" class="btn btn-primary btn-sm">
                        <i class="bi bi-check-lg me-1"></i> Enregistrer la présence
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
    const form = document.getElementById('cp-manual-form');
    if (!form) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const errDiv = document.getElementById('modal-error');
    const succDiv = document.getElementById('modal-success');
    const saveBtn = document.getElementById('save-manual-btn');

    const searchInput = document.getElementById('cp-student-fast-search');
    const searchResults = document.getElementById('cp-student-search-results');
    const lastNameInput = document.getElementById('manual_last_name');
    const middleNameInput = document.getElementById('manual_middle_name');
    const firstNameInput = document.getElementById('manual_first_name');
    let searchTimer = null;

    if (searchInput && searchResults) {
        searchInput.addEventListener('input', function () {
            const q = searchInput.value.trim();
            clearTimeout(searchTimer);
            if (q.length < 2) {
                searchResults.innerHTML = '';
                searchResults.classList.add('d-none');
                return;
            }
            searchTimer = setTimeout(() => {
                fetch('{{ route("api.cp.students.search") }}?q=' + encodeURIComponent(q), {
                    headers: { 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(items => {
                    searchResults.innerHTML = '';
                    if (!Array.isArray(items) || items.length === 0) {
                        const emptyItem = document.createElement('div');
                        emptyItem.className = 'list-group-item small text-muted';
                        emptyItem.textContent = 'Aucun étudiant trouvé dans votre auditoire.';
                        searchResults.appendChild(emptyItem);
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
                                lastNameInput.value = item.last_name || '';
                                middleNameInput.value = item.middle_name || '';
                                firstNameInput.value = item.first_name || '';
                                searchInput.value = item.full_name || '';
                                searchResults.classList.add('d-none');
                            });
                            searchResults.appendChild(btn);
                        });
                    }
                    searchResults.classList.remove('d-none');
                })
                .catch(() => {
                    searchResults.classList.add('d-none');
                });
            }, 200);
        });

        document.addEventListener('click', function (e) {
            if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
                searchResults.classList.add('d-none');
            }
        });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        errDiv.classList.add('d-none');
        succDiv.classList.add('d-none');
        saveBtn.disabled = true;

        const scoreVal = document.getElementById('manual_score').value;
        const arrivedAtVal = document.getElementById('manual_arrived_at').value;
        const payload = {
            last_name: document.getElementById('manual_last_name').value,
            middle_name: document.getElementById('manual_middle_name').value,
            first_name: document.getElementById('manual_first_name').value,
            score: scoreVal !== '' ? parseFloat(scoreVal) : null,
            arrived_at: arrivedAtVal !== '' ? arrivedAtVal : null,
        };

        fetch('{{ route("api.cp.attendances.manual") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        })
        .then(response => response.json().then(data => ({ status: response.status, body: data })))
        .then(({ status, body }) => {
            saveBtn.disabled = false;
            if (status === 201 && body.success) {
                succDiv.textContent = body.message;
                succDiv.classList.remove('d-none');
                setTimeout(() => { window.location.reload(); }, 1200);
            } else {
                errDiv.textContent = body.message || 'Erreur lors de l\'enregistrement.';
                errDiv.classList.remove('d-none');
            }
        })
        .catch(err => {
            saveBtn.disabled = false;
            errDiv.textContent = 'Erreur réseau lors de l\'envoi.';
            errDiv.classList.remove('d-none');
        });
    });
});
</script>
@endpush

