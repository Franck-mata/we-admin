@extends('layouts.app')

@section('title', 'Projection QR Code - WeAdmin')
@section('page-title', 'QR Code de présence (Séance en direct)')

@section('sidebar-menu')
    <li class="nav-item">
        <a href="{{ route('cp.dashboard') }}" class="nav-link">
            <i class="bi bi-speedometer2"></i> Tableau de bord
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('cp.qr') }}" class="nav-link active">
            <i class="bi bi-qr-code"></i> Projection QR Code
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('cp.today') }}" class="nav-link">
            <i class="bi bi-list-check"></i> Scans d'aujourd'hui
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('cp.archive') }}" class="nav-link">
            <i class="bi bi-archive"></i> Historique des séances
        </a>
    </li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8 col-xl-7">
        @if(!$activeSession)
            <div class="card shadow-sm border-0 text-center py-5">
                <div class="card-body">
                    <div class="mb-3 text-muted display-4">
                        <i class="bi bi-lock-fill"></i>
                    </div>
                    <h4 class="fw-bold">Aucune séance n'est actuellement ouverte</h4>
                    <p class="text-muted small max-w-md mx-auto mb-4">
                        Le titulaire n'a pas encore ouvert la prise des présences pour ce cours. Les QR codes ne peuvent être projetés que pendant les heures autorisées (RM-12).
                    </p>
                    <a href="{{ route('cp.dashboard') }}" class="btn btn-outline-primary">
                        <i class="bi bi-arrow-left me-1"></i> Retour au tableau de bord
                    </a>
                </div>
            </div>
        @else
            <!-- Verrou GPS & QR dynamique -->
            <div class="card shadow-sm border-0 text-center">
                <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
                    <span class="fw-bold"><i class="bi bi-broadcast text-danger me-1"></i> {{ $activeSession->course->title }}</span>
                    <span class="badge bg-success">Séance en direct</span>
                </div>
                <div class="card-body p-4">
                    <!-- Écran initial : bouton de déverrouillage GPS -->
                    <div id="gps-prompt-zone">
                        <div class="mb-3 text-primary display-5">
                            <i class="bi bi-geo-alt-fill"></i>
                        </div>
                        <h5 class="fw-bold mb-2">Validation de votre présence sur le campus</h5>
                        <p class="text-muted small mb-4">
                            Pour afficher le QR code et enregistrer automatiquement votre propre présence (RM-18), l'application doit vérifier que vous êtes bien présent à l'<strong>ISIPA Shaumba</strong>.
                        </p>
                        <button type="button" id="start-btn" class="btn btn-primary px-4 py-2">
                            <i class="bi bi-unlock-fill me-1"></i> Valider ma position et afficher le QR
                        </button>
                    </div>

                    <!-- Zone de chargement / géolocalisation en cours -->
                    <div id="loading-zone" class="d-none py-4">
                        <div class="spinner-border text-primary mb-3" role="status"></div>
                        <div class="fw-bold">Acquisition de votre position GPS...</div>
                        <div class="small text-muted">Veuillez autoriser l'accès à la localisation si demandé.</div>
                    </div>

                    <!-- Zone d'erreur GPS détaillée -->
                    <div id="error-zone" class="d-none text-start alert alert-danger p-3 my-3">
                        <div class="d-flex align-items-center mb-2">
                            <i class="bi bi-exclamation-triangle-fill fs-4 me-2"></i>
                            <strong id="error-title">Erreur de localisation</strong>
                        </div>
                        <p id="error-msg" class="mb-2 small"></p>
                        <div id="error-guide" class="small bg-white p-2 rounded border text-muted"></div>
                        <div class="mt-3 text-center">
                            <button type="button" id="retry-btn" class="btn btn-danger btn-sm">
                                <i class="bi bi-arrow-clockwise me-1"></i> Réessayer
                            </button>
                        </div>
                    </div>

                    <!-- Zone QR Code actif -->
                    <div id="qr-active-zone" class="d-none">
                        <!-- Notification présence CP -->
                        <div id="cp-gate-alert" class="alert alert-success alert-dismissible fade show small text-start py-2 mb-3 d-none" role="alert">
                            <i class="bi bi-check-circle-fill me-1"></i> <strong>Votre présence a été enregistrée avec succès !</strong> (Arrivée constatée à l'ISIPA Shaumba).
                        </div>

                        <!-- Compte à rebours dynamique -->
                        <div class="d-flex justify-content-between align-items-center mb-3 px-3">
                            <span class="small text-muted"><i class="bi bi-shield-check text-success"></i> Jeton sécurisé dynamique</span>
                            <span class="badge bg-primary fs-6" id="countdown-badge">15s</span>
                        </div>

                        <div class="progress mb-4" style="height: 6px;">
                            <div id="progress-bar" class="progress-bar bg-primary progress-bar-striped progress-bar-animated" role="progressbar" style="width: 100%;"></div>
                        </div>

                        <!-- Canvas QR Code -->
                        <div class="d-flex justify-content-center my-3 p-3 bg-light rounded border">
                            <div id="qrcode-container" style="min-width: 260px; min-height: 260px;"></div>
                        </div>

                        <div class="small text-muted mt-2">
                            Les étudiants doivent scanner ce code depuis leur smartphone.<br>
                            Le code change automatiquement toutes les {{ $activeSession->course->settings->qr_ttl_seconds ?? 15 }} secondes (RM-07).
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-light text-muted small py-2">
                    Fin de séance prévue à <strong>{{ $activeSession->ends_at->format('H:i') }}</strong>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/qrcode.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    @if(!$activeSession)
        return;
    @endif

    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const startBtn = document.getElementById('start-btn');
    const retryBtn = document.getElementById('retry-btn');
    const gpsPromptZone = document.getElementById('gps-prompt-zone');
    const loadingZone = document.getElementById('loading-zone');
    const errorZone = document.getElementById('error-zone');
    const errorTitle = document.getElementById('error-title');
    const errorMsg = document.getElementById('error-msg');
    const errorGuide = document.getElementById('error-guide');
    const qrActiveZone = document.getElementById('qr-active-zone');
    const qrcodeContainer = document.getElementById('qrcode-container');
    const countdownBadge = document.getElementById('countdown-badge');
    const progressBar = document.getElementById('progress-bar');
    const cpGateAlert = document.getElementById('cp-gate-alert');

    let qrcode = null;
    let timerInterval = null;
    let secondsLeft = 15;
    let totalTtl = 15;
    let isPaused = false;
    let isFetchingQrToken = false;

    // Détection de visibilité (Section 6.6 : pause si onglet masqué)
    document.addEventListener('visibilitychange', function () {
        isPaused = document.hidden;
    });

    startBtn.addEventListener('click', initGpsAndQr);
    retryBtn.addEventListener('click', initGpsAndQr);

    function initGpsAndQr() {
        gpsPromptZone.classList.add('d-none');
        errorZone.classList.add('d-none');
        loadingZone.classList.remove('d-none');

        if (!window.isSecureContext) {
            showError('Connexion sécurisée requise', 'Le navigateur bloque la géolocalisation sur une connexion HTTP. Ouvrez le site avec son adresse HTTPS.', '');
            return;
        }

        fetchQrToken();
    }

    function handleGeoError(err) {
        const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
        let guide = '';

        if (isIOS) {
            guide = '<strong>Sur iPhone :</strong> Rendez-vous dans <em>Réglages > Confidentialité et sécurité > Service de localisation > Safari</em>, choisissez « Lorsque l\'app est active » et activez impérativement la <strong>Position précise</strong>.';
        } else {
            guide = '<strong>Sur Android :</strong> Autorisez la localisation dans les paramètres du site (icône cadenas à gauche de l\'URL) et activez la <strong>Précision de la localisation Google</strong>.';
        }

        let message = 'Impossible d\'obtenir votre position géographique.';
        if (err.code === 1) {
            message = 'L\'autorisation de géolocalisation a été refusée.';
        } else if (err.code === 2) {
            message = 'Position indisponible. Déplacez-vous près d\'une fenêtre ou à l\'extérieur pour capter le signal GPS.';
        } else if (err.code === 3) {
            message = 'Délai d\'attente GPS dépassé. Veuillez réessayer.';
        }

        showError('Accès à la position requis', message, guide);
    }

    function showError(title, message, guide) {
        loadingZone.classList.add('d-none');
        qrActiveZone.classList.add('d-none');
        errorTitle.textContent = title;
        errorMsg.textContent = message;
        errorGuide.innerHTML = guide;
        errorZone.classList.remove('d-none');
    }

    function fetchQrToken() {
        if (isPaused || isFetchingQrToken) return;

        isFetchingQrToken = true;
        loadingZone.classList.remove('d-none');
        errorZone.classList.add('d-none');
        qrActiveZone.classList.add('d-none');

        window.WeAdminLocation.getPrecisePosition(Number(@json($activeSession->course->settings->geo_max_accuracy_m ?? 50)))
            .then(position => fetch('{{ route("api.cp.qr-token") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    lat: position.coords.latitude,
                    lng: position.coords.longitude,
                    accuracy: position.coords.accuracy
                })
            }))
            .then(response => response.json()
                .catch(() => {
                    throw new Error('Réponse serveur illisible. Rechargez la page et vérifiez que votre session est toujours active.');
                })
                .then(body => ({ status: response.status, body })))
            .then(({ status, body }) => {
                if (status !== 200 || !body.success) {
                    showError('Refus du serveur', body.message || 'Impossible d\'obtenir le jeton.', '');
                    return;
                }

                if (body.cp_gate_recorded) {
                    cpGateAlert.classList.remove('d-none');
                }

                renderQr(body.token, body.expires_in);
            })
            .catch(error => {
                if (typeof error.code === 'number') {
                    handleGeoError(error);
                    return;
                }

                showError('Erreur de connexion', error.message || 'Impossible de joindre le serveur. Vérifiez votre connexion Internet puis réessayez.', '');
            })
            .finally(() => {
                isFetchingQrToken = false;
                loadingZone.classList.add('d-none');
            });
    }

    function renderQr(token, expiresIn) {
        qrActiveZone.classList.remove('d-none');
        secondsLeft = expiresIn || 15;
        totalTtl = secondsLeft;

        if (!qrcode) {
            qrcode = new QRCode(qrcodeContainer, {
                text: token,
                width: 260,
                height: 260,
                colorDark: '#000000',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.M
            });
        } else {
            qrcode.clear();
            qrcode.makeCode(token);
        }

        updateCountdownUI();

        if (timerInterval) clearInterval(timerInterval);
        timerInterval = setInterval(tick, 1000);
    }

    function tick() {
        if (isPaused) return;

        secondsLeft--;
        updateCountdownUI();

        if (secondsLeft <= 0) {
            clearInterval(timerInterval);
            fetchQrToken();
        }
    }

    function updateCountdownUI() {
        countdownBadge.textContent = secondsLeft + 's';
        const pct = Math.max(0, Math.min(100, (secondsLeft / totalTtl) * 100));
        progressBar.style.width = pct + '%';
        if (secondsLeft <= 3) {
            progressBar.className = 'progress-bar bg-danger progress-bar-striped progress-bar-animated';
            countdownBadge.className = 'badge bg-danger fs-6';
        } else {
            progressBar.className = 'progress-bar bg-primary progress-bar-striped progress-bar-animated';
            countdownBadge.className = 'badge bg-primary fs-6';
        }
    }
});
</script>
@endpush
