@extends('layouts.app')

@section('title', 'Réglages du cours - WeAdmin')
@section('page-title', 'Réglages du cours et barème')

@section('sidebar-menu')
    <li class="nav-item">
        <a href="{{ route('teacher.dashboard') }}" class="nav-link">
            <i class="bi bi-speedometer2"></i> Tableau de bord
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.today') }}" class="nav-link">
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
        <a href="{{ route('teacher.settings.edit') }}" class="nav-link active">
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
<div class="row g-4">
    <div class="col-lg-8">
        <form action="{{ route('teacher.settings.update') }}" method="POST">
            @csrf
            @method('PUT')

            <!-- Géolocalisation ISIPA -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-geo-alt-fill text-danger me-2"></i>Périmètre GPS - ISIPA Shaumba</h5>
                    <button type="button" id="btn-detect-gps" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-crosshair me-1"></i> Capturer ma position actuelle ici
                    </button>
                </div>
                <div class="card-body">
                    <div class="alert alert-light border small text-muted mb-3">
                        <i class="bi bi-info-circle me-1"></i> <strong>Règle RM-05 :</strong> Le serveur vérifie que l'étudiant et le CP sont situés dans le rayon de l'institut avec une précision suffisante. Les coordonnées ci-dessous définissent le centre du campus ISIPA Shaumba.
                    </div>
                    <div id="gps-feedback" class="alert alert-info small d-none mb-3"></div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Latitude ISIPA Shaumba :</label>
                            <input type="number" step="0.00000001" name="geo_lat" id="geo_lat" class="form-control" 
                                   value="{{ old('geo_lat', $settings->geo_lat) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Longitude ISIPA Shaumba :</label>
                            <input type="number" step="0.00000001" name="geo_lng" id="geo_lng" class="form-control" 
                                   value="{{ old('geo_lng', $settings->geo_lng) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Rayon autorisé (mètres) :</label>
                            <div class="input-group">
                                <input type="number" name="geo_radius_m" id="geo_radius_m" class="form-control" 
                                       value="{{ old('geo_radius_m', $settings->geo_radius_m ?? 350) }}" min="10" max="5000" required>
                                <span class="input-group-text">mètres</span>
                            </div>
                            <div class="form-text small">Conseillé : 350 m pour couvrir l'ensemble du campus et salles fermées.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Précision GPS maximale admise :</label>
                            <div class="input-group">
                                <input type="number" name="geo_max_accuracy_m" id="geo_max_accuracy_m" class="form-control" 
                                       value="{{ old('geo_max_accuracy_m', $settings->geo_max_accuracy_m ?? 150) }}" min="5" max="500" required>
                                <span class="input-group-text">mètres</span>
                            </div>
                            <div class="form-text small">Conseillé : 150 m pour éviter le rejet des téléphones en intérieur.</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Barème de cotation (RM-01, RM-04) -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-award-fill text-warning me-2"></i>Barème de présence et ponctualité</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-light border small text-muted mb-3">
                        <i class="bi bi-info-circle me-1"></i> <strong>Règle RM-01 :</strong> Cote calculée à la minute entière. Cote maximale jusqu'à la tolérance, puis baisse par palier de temps.
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">Cote maximale :</label>
                            <input type="number" name="grading_max" class="form-control" 
                                   value="{{ old('grading_max', $settings->grading_max) }}" min="1" max="100" required>
                            <div class="form-text small">Par défaut : 10 points.</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">Tolérance initiale :</label>
                            <div class="input-group">
                                <input type="number" name="grading_tolerance_minutes" class="form-control" 
                                       value="{{ old('grading_tolerance_minutes', $settings->grading_tolerance_minutes) }}" min="0" max="240" required>
                                <span class="input-group-text">min</span>
                            </div>
                            <div class="form-text small">30 min : 10/10 jusqu'à 8h30.</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">Pas de pénalité :</label>
                            <div class="input-group">
                                <input type="number" name="grading_step_minutes" class="form-control" 
                                       value="{{ old('grading_step_minutes', $settings->grading_step_minutes) }}" min="1" max="240" required>
                                <span class="input-group-text">min</span>
                            </div>
                            <div class="form-text small">Par défaut : 30 min.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Pénalité par pas (demi-points) :</label>
                            <input type="number" name="grading_penalty_half_points" class="form-control" 
                                   value="{{ old('grading_penalty_half_points', $settings->grading_penalty_half_points) }}" min="1" max="20" required>
                            <div class="form-text small">2 demi-points = 1.0 point retiré par palier.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Seuil de refus des scans (retard limite) :</label>
                            <div class="input-group">
                                <input type="number" name="absence_threshold_minutes" class="form-control" 
                                       value="{{ old('absence_threshold_minutes', $settings->absence_threshold_minutes) }}" min="1" max="480">
                                <span class="input-group-text">min</span>
                            </div>
                            <div class="form-text small">Optionnel. Laisser vide pour accepter les scans jusqu'à la fin du cours.</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Paramètres QR Code -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-qr-code text-primary me-2"></i>Sécurité du QR Code dynamique</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Durée de validité du QR (TTL) :</label>
                            <div class="input-group">
                                <input type="number" name="qr_ttl_seconds" class="form-control" 
                                       value="{{ old('qr_ttl_seconds', $settings->qr_ttl_seconds) }}" min="5" max="120" required>
                                <span class="input-group-text">sec</span>
                            </div>
                            <div class="form-text small">Défaut : 15 secondes. Renouvelé automatiquement sur l'écran du CP.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Tolérance de latence réseau (slots) :</label>
                            <div class="input-group">
                                <input type="number" name="qr_grace_slots" class="form-control" 
                                       value="{{ old('qr_grace_slots', $settings->qr_grace_slots) }}" min="0" max="5" required>
                                <span class="input-group-text">slot(s)</span>
                            </div>
                            <div class="form-text small">Défaut : 1 slot (tolère le jeton précédent en cas de latence).</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end mb-4">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-check2-circle me-1"></i> Enregistrer les modifications
                </button>
            </div>
        </form>
    </div>

    <!-- Panneau latéral : Informations & Confidentialité -->
    <div class="col-lg-4">
        <!-- Informations du cours -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-light py-3">
                <h6 class="mb-0 fw-bold"><i class="bi bi-mortarboard me-1"></i> Cours</h6>
            </div>
            <div class="card-body">
                <h5 class="card-title text-primary fw-bold">{{ $course->title }}</h5>
                <p class="card-text small text-muted mb-2">Code : <strong>{{ $course->code }}</strong></p>
                <ul class="list-unstyled small mb-0">
                    <li class="mb-1"><i class="bi bi-building me-1"></i> <strong>Institut :</strong> {{ $course->institution_name }}</li>
                    <li class="mb-1"><i class="bi bi-calendar-event me-1"></i> <strong>Année :</strong> {{ $course->academic_year }}</li>
                    <li><i class="bi bi-person-badge me-1"></i> <strong>Titulaire :</strong> {{ $course->teacher->full_name }}</li>
                </ul>
            </div>
        </div>

        <!-- Section Confidentialité & RGPD / Vie privée (Section 9) -->
        <div class="card shadow-sm border-0">
            <div class="card-header bg-danger text-white py-3">
                <h6 class="mb-0 fw-bold"><i class="bi bi-shield-lock-fill me-1"></i> Vie privée et données GPS</h6>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">
                    Conformément aux principes de minimisation des données (Section 9 du plan), les coordonnées GPS exactes des étudiants et CP peuvent être purgées une fois la vérification de présence effectuée.
                </p>
                <form action="{{ route('teacher.settings.purge-coordinates') }}" method="POST" onsubmit="return confirm('Êtes-vous sûr de vouloir purger toutes les coordonnées GPS enregistrées ? Les présences et cotes resteront intactes.');">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger w-100 btn-sm">
                        <i class="bi bi-trash3-fill me-1"></i> Purger les coordonnées GPS
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('btn-detect-gps');
    const feedback = document.getElementById('gps-feedback');
    const latInput = document.getElementById('geo_lat');
    const lngInput = document.getElementById('geo_lng');

    if (btn) {
        btn.addEventListener('click', function () {
            if (!navigator.geolocation) {
                alert('La géolocalisation n\'est pas supportée par votre navigateur.');
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Acquisition satellite en cours...';
            feedback.classList.remove('d-none');
            feedback.textContent = 'Connexion aux satellites GPS et API de précision... Veuillez patienter quelques secondes.';

            navigator.geolocation.getCurrentPosition(
                function (position) {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    const accuracy = Math.round(position.coords.accuracy);

                    latInput.value = lat.toFixed(7);
                    lngInput.value = lng.toFixed(7);

                    feedback.className = 'alert alert-success small mb-3';
                    feedback.innerHTML = `<strong>Coordonnées capturées avec succès !</strong><br>` +
                        `Latitude : ${lat.toFixed(7)}, Longitude : ${lng.toFixed(7)} (Précision : ±${accuracy} m).<br>` +
                        `Cliquez sur <em>« Enregistrer les réglages »</em> au bas de la page pour valider.`;

                    // Reverse geocoding gratuit via BigDataCloud pour confirmer le quartier
                    fetch(`https://api.bigdatacloud.net/data/reverse-geocode-client?latitude=${lat}&longitude=${lng}&localityLanguage=fr`)
                        .then(r => r.json())
                        .then(data => {
                            if (data && (data.locality || data.city)) {
                                feedback.innerHTML += `<br><span class="text-muted"><i class="bi bi-geo-alt"></i> Localité détectée : ${data.locality || data.city}, ${data.countryName || 'RDC'}</span>`;
                            }
                        })
                        .catch(() => {});

                    btn.disabled = false;
                    btn.innerHTML = '<i class="bi bi-check-circle me-1"></i> Position capturée !';
                },
                function (err) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="bi bi-crosshair me-1"></i> Réessayer la capture';
                    feedback.className = 'alert alert-danger small mb-3';
                    feedback.textContent = 'Impossible d\'obtenir la position GPS. Vérifiez que la localisation est activée dans votre navigateur.';
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
            );
        });
    }
});
</script>
@endpush

