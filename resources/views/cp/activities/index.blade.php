@extends('layouts.app')

@section('title', 'Séances Activités & Autres Cours - WeAdmin')
@section('page-title', 'Séances Activités & Autres Cours')


@section('content')
<div class="row mb-4">
    <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-calendar-event text-info me-2"></i>Activités & Autres cours (CP / CPA)</h4>
            <p class="text-muted small mb-0">Ouvrez des séances indépendantes pour d'autres cours ou le département avec capture GPS et QR Code.</p>
        </div>
        <div class="d-flex gap-2">
            @if($activeActivitySession)
                <a href="{{ route('cp.activities.today') }}" class="btn btn-success btn-sm">
                    <i class="bi bi-broadcast me-1"></i> Voir la séance active ({{ $activeActivitySession->course->title }})
                </a>
            @else
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#newActivityModal">
                    <i class="bi bi-plus-circle me-1"></i> Ouvrir une séance d'activité
                </button>
            @endif
        </div>
    </div>
</div>

@if($activeActivitySession)
<div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center mb-4 shadow-sm border-0">
    <div class="d-flex align-items-center my-1">
        <span class="spinner-grow spinner-grow-sm text-success me-3" role="status"></span>
        <div>
            <h6 class="mb-0 fw-bold">Séance en cours : {{ $activeActivitySession->course->title }}</h6>
            <span class="small text-muted">
                Début : {{ $activeActivitySession->starts_at->format('H:i') }} | Fin : {{ $activeActivitySession->ends_at->format('H:i') }}
            </span>
        </div>
    </div>
    <div class="d-flex gap-2 my-1">
        <a href="{{ route('cp.activities.qr') }}" class="btn btn-outline-dark btn-sm" target="_blank">
            <i class="bi bi-qr-code me-1"></i> Projeter le QR Code
        </a>
        <a href="{{ route('cp.activities.today') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-list-check me-1"></i> Gérer l'appel & confirmation
        </a>
    </div>
</div>
@endif

<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold"><i class="bi bi-clock-history me-2"></i>Historique des séances d'activités</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Activité / Cours</th>
                        <th>Horaires</th>
                        <th>Présences</th>
                        <th>Statut</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pastSessions as $s)
                        <tr>
                            <td class="fw-bold">{{ $s->starts_at->translatedFormat('d F Y') }}</td>
                            <td>
                                <span class="badge bg-light text-dark border fs-6">
                                    {{ $s->course->title }}
                                </span>
                            </td>
                            <td class="small text-muted">{{ $s->starts_at->format('H:i') }} - {{ $s->ends_at->format('H:i') }}</td>
                            <td>
                                <span class="badge bg-success">{{ $s->confirmed_count }} confirmés</span>
                                @if($s->pending_count > 0)
                                    <span class="badge bg-warning text-dark">{{ $s->pending_count }} en attente</span>
                                @endif
                            </td>
                            <td>
                                @if($s->status === 'open' && $s->closed_at === null)
                                    <span class="badge bg-success">En cours</span>
                                @else
                                    <span class="badge bg-secondary">Clôturée</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('cp.activities.show', $s) }}" class="btn btn-outline-primary" title="Consulter">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editActivityModal{{ $s->id }}" title="Modifier">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <a href="{{ route('cp.activities.export-pdf', $s) }}" class="btn btn-outline-danger" target="_blank" title="PDF">
                                        <i class="bi bi-file-earmark-pdf"></i>
                                    </a>
                                    <a href="{{ route('cp.activities.export-word', $s) }}" class="btn btn-outline-info" title="Word">
                                        <i class="bi bi-file-earmark-word"></i>
                                    </a>
                                    <form method="POST" action="{{ route('cp.activities.destroy', $s) }}" class="d-inline" onsubmit="return confirm('Supprimer définitivement cette séance d\'activité ?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger" title="Supprimer">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>

                                <div class="modal fade text-start" id="editActivityModal{{ $s->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <form method="POST" action="{{ route('cp.activities.update', $s) }}">
                                            @csrf
                                            @method('PATCH')
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title fw-bold">Modifier la séance d'activité</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold">Nom de l'activité</label>
                                                        <input type="text" name="title" class="form-control" value="{{ $s->course->title }}" required>
                                                    </div>
                                                    <div class="row g-2 mb-3">
                                                        <div class="col-6">
                                                            <label class="form-label small fw-bold">Heure début</label>
                                                            <input type="time" name="starts_at" class="form-control" value="{{ $s->starts_at->format('H:i') }}" required>
                                                        </div>
                                                        <div class="col-6">
                                                            <label class="form-label small fw-bold">Heure fin</label>
                                                            <input type="time" name="ends_at" class="form-control" value="{{ $s->ends_at->format('H:i') }}" required>
                                                        </div>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label small fw-bold">Rayon GPS (mètres)</label>
                                                        <input type="number" name="radius_m" class="form-control" value="{{ $s->radius_m ?? 100 }}" min="10" max="1000">
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                                                    <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                Aucune séance d'activité créée pour le moment.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($pastSessions->hasPages())
        <div class="card-footer bg-white border-top-0 py-3">
            {{ $pastSessions->links() }}
        </div>
    @endif
</div>

<!-- Modal Nouvelle Séance d'Activité -->
<div class="modal fade" id="newActivityModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-primary">
                    <i class="bi bi-plus-circle me-2"></i>Ouvrir une séance d'activité
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <form id="new-activity-form" action="{{ route('cp.activities.store') }}" method="POST">
                @csrf
                <input type="hidden" name="lat" id="cp_act_lat">
                <input type="hidden" name="lng" id="cp_act_lng">
                <div class="modal-body">
                    <div class="alert alert-info small mb-3">
                        <i class="bi bi-info-circle me-1"></i> Cette séance est propre au CP/CPA. Elle n'apparaîtra pas dans le cours d'Administration Web du professeur.
                    </div>

                    <!-- Choix activité existante ou nouvelle -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Type d'activité :</label>
                        <div class="d-flex gap-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="activity_mode" id="mode_existing" value="existing" {{ $activities->isNotEmpty() ? 'checked' : '' }} {{ $activities->isEmpty() ? 'disabled' : '' }}>
                                <label class="form-check-label small" for="mode_existing">Activité existante</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="activity_mode" id="mode_new" value="new" {{ $activities->isEmpty() ? 'checked' : '' }}>
                                <label class="form-check-label small" for="mode_new">Nouvelle activité</label>
                            </div>
                        </div>
                    </div>

                    @if($activities->isNotEmpty())
                    <div class="mb-3" id="existing_select_group">
                        <label for="course_id" class="form-label small fw-bold">Sélectionner l'activité existante :</label>
                        <select name="course_id" id="course_id" class="form-select">
                            @foreach($activities as $act)
                                <option value="{{ $act->id }}">{{ $act->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    <div class="mb-3 {{ $activities->isNotEmpty() ? 'd-none' : '' }}" id="new_title_group">
                        <label for="new_title" class="form-label small fw-bold">Nom de la nouvelle activité / du cours :</label>
                        <input type="text" name="new_title" id="new_title" class="form-control" placeholder="Ex: Réseaux informatiques, Réunion de classe...">
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Heure de début :</label>
                            <input type="time" name="starts_at" class="form-control" value="{{ now(config('app.timezone'))->format('H:i') }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Heure de fin :</label>
                            <input type="time" name="ends_at" class="form-control" value="{{ now(config('app.timezone'))->addHours(4)->format('H:i') }}" required>
                        </div>
                    </div>

                    <!-- Capture GPS -->
                    <div class="mb-3 p-3 bg-light rounded border">
                        <label class="form-label small fw-bold d-block mb-1">Position géographique indépendante de cette activité :</label>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <button type="button" class="btn btn-outline-primary btn-sm" id="btn-capture-gps">
                                <i class="bi bi-geo-alt me-1"></i> Capturer ma position GPS actuelle
                            </button>
                            <span class="badge bg-secondary" id="gps-status">Position requise</span>
                        </div>
                        <div id="gps-guide-container" class="d-none mt-2"></div>
                        <div class="row g-2 mt-1">
                            <div class="col-6">
                                <label class="form-label small text-muted mb-1">Rayon autorisé (mètres) :</label>
                                <input type="number" name="radius_m" class="form-control form-control-sm" value="150" min="20" max="500">
                            </div>
                            <div class="col-6">
                                <label class="form-label small text-muted mb-1">Tolérance précision GPS (m) :</label>
                                <input type="number" name="max_accuracy_m" class="form-control form-control-sm" value="250" min="50" max="500">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-check-circle me-1"></i> Lancer la séance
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
    const modeExisting = document.getElementById('mode_existing');
    const modeNew = document.getElementById('mode_new');
    const existGroup = document.getElementById('existing_select_group');
    const newGroup = document.getElementById('new_title_group');

    function toggleMode() {
        if (modeNew && modeNew.checked) {
            if (existGroup) existGroup.classList.add('d-none');
            if (newGroup) newGroup.classList.remove('d-none');
        } else {
            if (existGroup) existGroup.classList.remove('d-none');
            if (newGroup) newGroup.classList.add('d-none');
        }
    }

    if (modeExisting) modeExisting.addEventListener('change', toggleMode);
    if (modeNew) modeNew.addEventListener('change', toggleMode);

    // Capture GPS synchrone strict (Safari, Chrome, Edge, Firefox, Opera, Phoenix)
    const btnGps = document.getElementById('btn-capture-gps');
    const gpsStatus = document.getElementById('gps-status');
    const gpsGuide = document.getElementById('gps-guide-container');
    const inputLat = document.getElementById('cp_act_lat');
    const inputLng = document.getElementById('cp_act_lng');
    const activityForm = document.getElementById('new-activity-form');

    function acquireActivityGps(onSuccess = null) {
        if (!navigator.geolocation) {
            gpsStatus.className = 'badge bg-danger';
            gpsStatus.textContent = 'Géolocalisation non supportée';
            return;
        }

        btnGps.disabled = true;
        gpsStatus.className = 'badge bg-warning text-dark';
        gpsStatus.textContent = 'Acquisition GPS en cours...';
        if (gpsGuide) {
            gpsGuide.classList.add('d-none');
            gpsGuide.innerHTML = '';
        }

        const geoPromise = window.WeAdminGeo && typeof window.WeAdminGeo.acquirePosition === 'function'
            ? window.WeAdminGeo.acquirePosition({ forceRefresh: true })
            : new Promise((res, rej) => navigator.geolocation.getCurrentPosition(res, rej, { enableHighAccuracy: true, timeout: 9000, maximumAge: 0 }));

        geoPromise
            .then(pos => {
                if (pos && pos.coords) {
                    inputLat.value = pos.coords.latitude;
                    inputLng.value = pos.coords.longitude;
                    gpsStatus.className = 'badge bg-success';
                    gpsStatus.textContent = `Position capturée (±${Math.round(pos.coords.accuracy)}m)`;
                    btnGps.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i> Actualiser ma position GPS';
                    if (typeof onSuccess === 'function') {
                        onSuccess();
                    }
                }
            })
            .catch(err => {
                gpsStatus.className = 'badge bg-danger';
                gpsStatus.textContent = 'GPS requis / refusé';
                btnGps.innerHTML = '<i class="bi bi-arrow-clockwise me-1"></i> Réessayer le GPS';
                if (gpsGuide && window.WeAdminGeo && typeof window.WeAdminGeo.getTroubleshootingGuide === 'function') {
                    gpsGuide.innerHTML = window.WeAdminGeo.getTroubleshootingGuide(err?.code);
                    gpsGuide.classList.remove('d-none');
                }
            })
            .finally(() => {
                btnGps.disabled = false;
            });
    }

    if (btnGps) {
        btnGps.addEventListener('click', () => acquireActivityGps());
    }

    if (activityForm) {
        activityForm.addEventListener('submit', function (e) {
            if (!inputLat.value || !inputLng.value) {
                e.preventDefault();
                acquireActivityGps(() => {
                    activityForm.submit();
                });
            }
        });
    }
});
</script>
@endpush
