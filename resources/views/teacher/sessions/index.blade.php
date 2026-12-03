@extends('layouts.app')

@section('title', 'Gestion des séances - WeAdmin')
@section('page-title', 'Séances de cours')


@section('content')
<div class="row mb-4">
    <div class="col-12">
        @if($activeSession)
            <div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center shadow-sm">
                <div>
                    <h5 class="alert-heading mb-1"><i class="bi bi-broadcast"></i> Une séance est actuellement EN DIRECT</h5>
                    <p class="mb-0 small">
                        Début du cours : <strong>{{ $activeSession->starts_at->format('H:i') }}</strong> | 
                        Fin prévue : <strong>{{ $activeSession->ends_at->format('H:i') }}</strong> | 
                        Ouverture scans : <strong>{{ $activeSession->opens_at->format('H:i') }}</strong>
                    </p>
                </div>
                <div class="mt-2 mt-md-0 d-flex gap-2">
                    <a href="{{ route('teacher.today') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-eye"></i> Accéder à l'appel en direct
                    </a>
                    <form action="{{ route('teacher.sessions.close', $activeSession) }}" method="POST" onsubmit="return confirm('Voulez-vous vraiment clôturer cette séance maintenant ?');">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-danger btn-sm">
                            <i class="bi bi-stop-circle"></i> Clôturer maintenant
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Ouvrir maintenant (RM-09) -->
    <div class="col-lg-5">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-lightning-charge-fill me-1"></i> <strong>Ouvrir une séance maintenant</strong>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">
                    Ouvre immédiatement la prise des présences. L'heure d'ouverture est fixée à l'instant présent.
                </p>
                <form id="open-now-session-form" action="{{ route('teacher.sessions.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="action" value="open_now">
                    <input type="hidden" name="course_id" value="{{ $course->id }}">
                    <input type="hidden" name="lat" id="teacher_open_lat">
                    <input type="hidden" name="lng" id="teacher_open_lng">
                    <input type="hidden" name="radius_m" id="teacher_open_radius_m" value="100">

                    @if(isset($auditoires) && $auditoires->isNotEmpty())
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Auditoire concerné :</label>
                        <select name="auditoire_id" class="form-select">
                            @foreach($auditoires as $aud)
                                <option value="{{ $aud->id }}" @selected($course->auditoire_id === $aud->id)>{{ $aud->code }} — {{ $aud->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Début officiel du cours (référence du barème) :</label>
                        <input type="datetime-local" name="starts_at" class="form-control" 
                               value="{{ now()->format('Y-m-d\TH:i') }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Fin de la séance :</label>
                        <input type="datetime-local" name="ends_at" class="form-control" 
                               value="{{ now()->addHours(4)->format('Y-m-d\TH:i') }}" required>
                    </div>

                    <!-- Bloc de capture GPS enseignant -->
                    <div class="p-3 bg-light rounded border mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small fw-bold text-dark"><i class="bi bi-geo-alt-fill text-danger me-1"></i> Position GPS de la salle</span>
                            <span id="teacher-gps-badge" class="badge bg-secondary">Non capturée</span>
                        </div>
                        <p class="small text-muted mb-2" id="teacher-gps-desc">
                            Capturez votre position dans la salle pour que seuls les étudiants présents aux environs puissent scanner.
                        </p>
                        <button type="button" id="btn-capture-teacher-gps" class="btn btn-outline-primary btn-sm w-100">
                            <i class="bi bi-crosshair me-1"></i> Capturer ma position actuelle
                        </button>
                    </div>

                    <button type="submit" id="btn-submit-open-now" class="btn btn-success w-100" @disabled($activeSession !== null)>
                        <i class="bi bi-play-circle-fill me-1"></i> Ouvrir immédiatement
                    </button>
                    @if($activeSession)
                        <div class="form-text text-danger mt-1 small">
                            Une séance est déjà active. Clôturez-la avant d'en ouvrir une nouvelle (RM-11).
                        </div>
                    @endif
                </form>
            </div>
        </div>
    </div>

    <!-- Programmer une séance future (RM-09, RM-10) -->
    <div class="col-lg-7">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-secondary text-white">
                <i class="bi bi-calendar-plus me-1"></i> <strong>Programmer une séance future</strong>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">
                    La séance s'ouvrira à l'heure prévue. Après l'appel nominal, clôturez-la pour comptabiliser les présences et absences.
                </p>
                <form action="{{ route('teacher.sessions.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="action" value="schedule">
                    <input type="hidden" name="course_id" value="{{ $course->id }}">

                    @if(isset($auditoires) && $auditoires->isNotEmpty())
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Auditoire concerné :</label>
                        <select name="auditoire_id" class="form-select">
                            @foreach($auditoires as $aud)
                                <option value="{{ $aud->id }}" @selected($course->auditoire_id === $aud->id)>{{ $aud->code }} — {{ $aud->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Ouverture des scans :</label>
                            <input type="datetime-local" name="opens_at" class="form-control" 
                                   value="{{ now()->addDay()->setTime(7, 30)->format('Y-m-d\TH:i') }}" required>
                            <div class="form-text small">Heure à laquelle les QR s'affichent.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Début officiel du cours :</label>
                            <input type="datetime-local" name="starts_at" class="form-control" 
                                   value="{{ now()->addDay()->setTime(8, 0)->format('Y-m-d\TH:i') }}" required>
                            <div class="form-text small">Référence pour le barème (10/10).</div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Fin de la séance :</label>
                        <input type="datetime-local" name="ends_at" class="form-control" 
                               value="{{ now()->addDay()->setTime(12, 0)->format('Y-m-d\TH:i') }}" required>
                    </div>

                    <button type="submit" class="btn btn-outline-primary w-100">
                        <i class="bi bi-calendar2-check me-1"></i> Enregistrer la programmation
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Liste des séances -->
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0 fw-bold"><i class="bi bi-list-ul me-2"></i>Historique des séances</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Auditoire</th>
                        <th>Ouverture scans</th>
                        <th>Début cours</th>
                        <th>Fin prévue</th>
                        <th>Statut effectif</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sessions as $session)
                        @php $status = $session->effective_status; @endphp
                        <tr>
                            <td class="fw-bold">{{ $session->starts_at->translatedFormat('d F Y') }}</td>
                            <td><span class="badge bg-info text-dark">{{ $session->auditoire?->code ?? 'AP2A' }}</span></td>
                            <td>{{ $session->opens_at->format('H:i') }}</td>
                            <td>{{ $session->starts_at->format('H:i') }}</td>
                            <td>{{ $session->ends_at->format('H:i') }}</td>
                            <td>
                                @if($status === 'open')
                                    <span class="badge bg-success"><i class="bi bi-play-circle me-1"></i>En direct (Ouverte)</span>
                                @elseif($status === 'awaiting_close')
                                    <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Appel à clôturer</span>
                                @elseif($status === 'scheduled')
                                    <span class="badge bg-info text-dark"><i class="bi bi-clock me-1"></i>Programmée</span>
                                @elseif($status === 'cancelled')
                                    <span class="badge bg-secondary"><i class="bi bi-x-circle me-1"></i>Annulée</span>
                                @else
                                    <span class="badge bg-dark"><i class="bi bi-check-circle me-1"></i>Clôturée</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editSessionModal{{ $session->id }}" title="Modifier les horaires / auditoire">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    @if(in_array($status, ['open', 'awaiting_close'], true))
                                        <a href="{{ route('teacher.today') }}" class="btn btn-outline-success">
                                            <i class="bi bi-broadcast"></i> {{ $status === 'open' ? 'Appel en direct' : 'Terminer l’appel' }}
                                        </a>
                                        <form action="{{ route('teacher.sessions.close', $session) }}" method="POST" onsubmit="return confirm('Clôturer cette séance ?');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-outline-danger">
                                                <i class="bi bi-stop-circle"></i> Clôturer
                                            </button>
                                        </form>
                                    @elseif($status === 'scheduled')
                                        <form action="{{ route('teacher.sessions.cancel', $session) }}" method="POST" onsubmit="return confirm('Annuler cette séance programmée ?');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-outline-warning">
                                                <i class="bi bi-x-circle"></i> Annuler
                                            </button>
                                        </form>
                                        <form action="{{ route('teacher.sessions.destroy', $session) }}" method="POST" class="d-inline" onsubmit="return confirm('Supprimer définitivement cette séance programmée ?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger">
                                                <i class="bi bi-trash"></i> Supprimer
                                            </button>
                                        </form>
                                    @else
                                        @if($status === 'closed')
                                            <a href="{{ route('teacher.archive.show', $session) }}" class="btn btn-outline-secondary">
                                                <i class="bi bi-archive"></i> Voir l'appel
                                            </a>
                                        @endif
                                        <form action="{{ route('teacher.sessions.destroy', $session) }}" method="POST" class="d-inline" onsubmit="return confirm('Supprimer définitivement cette séance ? Toutes ses présences, absences, alertes et données associées seront supprimées.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger">
                                                <i class="bi bi-trash"></i> Supprimer
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                <!-- Modal Modifier Séance -->
                                <div class="modal fade text-start" id="editSessionModal{{ $session->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <form method="POST" action="{{ route('teacher.sessions.update', $session) }}">
                                            @csrf
                                            @method('PATCH')
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title fw-bold">Modifier la séance</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                                </div>
                                                <div class="modal-body">
                                                    @if(isset($auditoires) && $auditoires->isNotEmpty())
                                                        <div class="mb-3">
                                                            <label class="form-label small fw-bold">Auditoire</label>
                                                            <select name="auditoire_id" class="form-select">
                                                                @foreach($auditoires as $aud)
                                                                    <option value="{{ $aud->id }}" @selected($session->auditoire_id === $aud->id)>{{ $aud->code }} — {{ $aud->name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    @endif
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold">Ouverture des scans</label>
                                                        <input type="datetime-local" name="opens_at" class="form-control" value="{{ $session->opens_at->format('Y-m-d\TH:i') }}">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold">Début du cours</label>
                                                        <input type="datetime-local" name="starts_at" class="form-control" value="{{ $session->starts_at->format('Y-m-d\TH:i') }}" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold">Fin de la séance</label>
                                                        <input type="datetime-local" name="ends_at" class="form-control" value="{{ $session->ends_at->format('Y-m-d\TH:i') }}" required>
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
                                Aucune séance enregistrée pour le moment.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($sessions->hasPages())
        <div class="card-footer bg-white">
            {{ $sessions->links() }}
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const btnCapture = document.getElementById('btn-capture-teacher-gps');
    const badge = document.getElementById('teacher-gps-badge');
    const desc = document.getElementById('teacher-gps-desc');
    const latInput = document.getElementById('teacher_open_lat');
    const lngInput = document.getElementById('teacher_open_lng');
    const form = document.getElementById('open-now-session-form');

    async function captureTeacherGps() {
        if (!navigator.geolocation) {
            alert('La géolocalisation n\'est pas supportée par votre navigateur.');
            return false;
        }

        badge.className = 'badge bg-warning text-dark';
        badge.textContent = 'Capture en cours...';
        btnCapture.disabled = true;

        try {
            const pos = await window.WeAdminLocation.getPrecisePosition(200, 7000);
            if (pos && pos.coords) {
                latInput.value = pos.coords.latitude;
                lngInput.value = pos.coords.longitude;
                badge.className = 'badge bg-success';
                badge.textContent = 'Position capturée';
                desc.innerHTML = `<span class="text-success fw-bold"><i class="bi bi-check-circle me-1"></i> Coordonnées fixées :</span> Lat ${pos.coords.latitude.toFixed(5)}, Lng ${pos.coords.longitude.toFixed(5)} (Précision : ±${Math.round(pos.coords.accuracy)}m)`;
                btnCapture.disabled = false;
                btnCapture.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i> Actualiser ma position';
                return true;
            } else {
                throw new Error('Délai dépassé ou signal GPS trop faible.');
            }
        } catch (e) {
            badge.className = 'badge bg-danger';
            badge.textContent = 'Échec capture';
            btnCapture.disabled = false;
            const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
            let guide = isIOS 
                ? 'Sur iPhone : Réglages > Safari > Emplacement > Autoriser + Activer Position exacte.' 
                : 'Sur Android : Autorisez la localisation dans les paramètres du site (cadenas URL) et activez la localisation de haute précision.';
            desc.innerHTML = `<span class="text-danger fw-bold"><i class="bi bi-exclamation-triangle me-1"></i> Localisation refusée ou indisponible.</span><br><small class="text-muted">${guide}</small>`;
            return false;
        }
    }

    if (btnCapture) {
        btnCapture.addEventListener('click', captureTeacherGps);
    }

    if (form) {
        form.addEventListener('submit', async function (e) {
            // Si pas encore capturé, on tente une capture rapide avant d'ouvrir
            if (!latInput.value && navigator.geolocation) {
                e.preventDefault();
                const captured = await captureTeacherGps();
                if (!captured) {
                    if (!confirm('La position GPS n\'a pas pu être capturée avec certitude. Voulez-vous tout de même ouvrir la séance avec les coordonnées par défaut du campus ?')) {
                        return;
                    }
                }
                form.submit();
            }
        });
    }
});
</script>
@endpush
