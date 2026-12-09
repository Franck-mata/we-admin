<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Projection QR Code Activité - WeAdmin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="{{ asset('vendor/qrcode.min.js') }}"></script>
    <style>
        body, html {
            min-height: 100vh;
            min-height: 100dvh;
            margin: 0;
            padding: 0;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #ffffff;
            font-family: system-ui, -apple-system, sans-serif;
        }
        .qr-screen-wrapper {
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 1.5rem 1rem;
            box-sizing: border-box;
        }
        .qr-box {
            background: #ffffff;
            padding: 20px;
            border-radius: 20px;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.45);
            display: inline-flex;
            justify-content: center;
            align-items: center;
            max-width: 90vw;
        }
        #qrcode {
            display: flex;
            justify-content: center;
            align-items: center;
            min-width: 240px;
            min-height: 240px;
        }
        #qrcode img, #qrcode canvas {
            display: block;
            margin: 0 auto;
            max-width: min(320px, 75vw);
            max-height: min(320px, 75vw);
            width: auto;
            height: auto;
        }
        .progress-bar-container {
            width: min(320px, 75vw);
            height: 8px;
            background-color: rgba(255, 255, 255, 0.2);
            border-radius: 4px;
            overflow: hidden;
            margin-top: 15px;
        }
        .progress-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, #10b981, #06b6d4);
            width: 100%;
            transition: width 1s linear;
        }
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="qr-screen-wrapper text-center">
        @if($activeSession)
            <div class="mb-3">
                <span class="status-pill bg-info text-dark shadow-sm mb-2">
                    <i class="bi bi-broadcast"></i> SÉANCE ACTIVITÉ / AUTRE COURS (CP)
                </span>
                <h1 class="fw-bold mb-1 fs-3 fs-md-2">{{ $activeSession->course->title }}</h1>
                <p class="text-white-50 small mb-0">Scannez ce QR Code avec votre téléphone pour valider votre présence</p>
                <div id="gps-status-badge" class="small text-info mt-1">
                    <i class="bi bi-geo-alt-fill me-1"></i> Coordonnées indépendantes de cette activité (Rayon : {{ (int)($activeSession->radius_m ?? $activeSession->course->settings->geo_radius_m ?? 150) }}m)
                </div>
            </div>

            <!-- Notification WebView éventuelle -->
            <div id="webview-alert-zone" class="d-none text-start mb-3" style="max-width: 480px; width: 100%;"></div>

            <!-- Écran initial : geste utilisateur obligatoire (Safari, Chrome, Edge, Firefox, Opera, Phoenix) -->
            <div id="gps-prompt-zone" class="card bg-dark border border-secondary text-white p-4 my-3 shadow-lg" style="max-width: 480px; width: 100%;">
                <div class="display-5 text-info mb-2"><i class="bi bi-geo-alt-fill"></i></div>
                <h5 class="fw-bold mb-2">Activation GPS requise</h5>
                <p class="small text-white-50 mb-3">
                    Pour garantir la présence dans la salle et projeter un QR Code indépendant de celui du professeur, veuillez autoriser votre position GPS.
                </p>
                <button type="button" id="start-btn" class="btn btn-info fw-bold text-dark px-4 py-2">
                    <i class="bi bi-unlock-fill me-1"></i> Autoriser le GPS & Afficher le QR Code
                </button>
            </div>

            <!-- Zone de chargement -->
            <div id="loading-zone" class="d-none my-4">
                <div class="spinner-border text-info mb-2" role="status"></div>
                <div class="small text-white-50">Acquisition GPS stricte & génération du QR Code...</div>
            </div>

            <!-- Zone d'erreur avec guide explicatif et bouton Réessayer -->
            <div id="error-zone" class="d-none alert alert-danger text-start p-3 my-3 shadow-lg" style="max-width: 520px; width: 100%;">
                <div class="d-flex align-items-center mb-2">
                    <i class="bi bi-exclamation-triangle-fill fs-4 me-2 text-danger"></i>
                    <strong id="error-title" class="fs-6">Erreur d'affichage du QR</strong>
                </div>
                <p id="error-msg" class="small mb-2"></p>
                <div id="error-guide" class="small my-2"></div>
                <div class="text-center mt-3">
                    <button type="button" id="retry-btn" class="btn btn-danger btn-sm px-4">
                        <i class="bi bi-arrow-clockwise me-1"></i> Réessayer
                    </button>
                </div>
            </div>

            <!-- Zone active QR Code -->
            <div id="qr-active-zone" class="d-none flex-column align-items-center">
                <div class="qr-box mb-2">
                    <div id="qrcode"></div>
                </div>

                <div class="progress-bar-container">
                    <div id="progress-fill" class="progress-bar-fill"></div>
                </div>
                <div class="small text-white-50 mt-2">
                    Renouvellement automatique du code dans <strong id="timer-text" class="text-white">15</strong>s
                </div>
            </div>

            <div class="mt-4 d-flex gap-2 justify-content-center flex-wrap">
                <a href="{{ route('cp.activities.today') }}" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Retour à l'appel
                </a>
                <button type="button" class="btn btn-light btn-sm" id="fullscreen-btn">
                    <i class="bi bi-fullscreen me-1"></i> Plein écran
                </button>
            </div>
        @else
            <div class="card shadow-lg border-0 bg-dark text-white p-4 text-center" style="max-width: 450px;">
                <i class="bi bi-calendar-x display-3 text-secondary mb-3"></i>
                <h3 class="fw-bold">Aucune séance d'activité active</h3>
                <p class="text-white-50 small mb-3">Veuillez d'abord ouvrir une séance d'activité depuis votre tableau de bord CP.</p>
                <a href="{{ route('cp.activities.index') }}" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-1"></i> Configurer une séance
                </a>
            </div>
        @endif
    </div>

    @if($activeSession)
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const sessionId = {{ $activeSession->id }};
        const qrContainer = document.getElementById('qrcode');
        const progressFill = document.getElementById('progress-fill');
        const timerText = document.getElementById('timer-text');
        const gpsPromptZone = document.getElementById('gps-prompt-zone');
        const startBtn = document.getElementById('start-btn');
        const fullscreenBtn = document.getElementById('fullscreen-btn');
        const loadingZone = document.getElementById('loading-zone');
        const errorZone = document.getElementById('error-zone');
        const errorTitle = document.getElementById('error-title');
        const errorMsg = document.getElementById('error-msg');
        const errorGuide = document.getElementById('error-guide');
        const qrActiveZone = document.getElementById('qr-active-zone');
        const retryBtn = document.getElementById('retry-btn');
        const webviewAlertZone = document.getElementById('webview-alert-zone');

        let qrcodeObj = null;
        let countdownInterval = null;
        let isPaused = false;
        let isFetching = false;
        let cachedCoords = null;

        // Détection environnement (Safari, Chrome, Edge, Firefox, Opera, Phoenix, WebViews)
        if (window.WeAdminGeo) {
            const env = window.WeAdminGeo.detectEnvironment();
            if ((env.inWebView || env.isOperaMini || !env.isSecure) && webviewAlertZone) {
                webviewAlertZone.innerHTML = window.WeAdminGeo.getTroubleshootingGuide();
                webviewAlertZone.classList.remove('d-none');
            }
        }

        document.addEventListener('visibilitychange', function () {
            isPaused = document.hidden;
            if (!isPaused && qrActiveZone.classList.contains('d-none') && errorZone.classList.contains('d-none') && gpsPromptZone.classList.contains('d-none')) {
                fetchQrToken();
            }
        });

        function startStrictGpsProjection() {
            if (gpsPromptZone) gpsPromptZone.classList.add('d-none');
            errorZone.classList.add('d-none');
            if (!window.isSecureContext) {
                showError('Connexion sécurisée requise', 'Le navigateur bloque la géolocalisation sur une connexion HTTP. Ouvrez le site en HTTPS.', '');
                return;
            }
            loadingZone.classList.remove('d-none');
            cachedCoords = null;
            fetchQrToken(true);
        }

        if (startBtn) {
            startBtn.addEventListener('click', startStrictGpsProjection);
        }

        if (retryBtn) {
            retryBtn.addEventListener('click', startStrictGpsProjection);
        }

        if (fullscreenBtn) {
            fullscreenBtn.addEventListener('click', toggleFullScreen);
        }

        async function acquireGpsCoords(force = false) {
            if (!force && cachedCoords) return cachedCoords;
            if (!window.WeAdminGeo) {
                const err = new Error('Module de géolocalisation indisponible.');
                err.code = 2;
                throw err;
            }
            const maxAcc = Number(@json($activeSession->course->settings->geo_max_accuracy_m ?? 250));
            const pos = window.WeAdminLocation
                ? await window.WeAdminLocation.getPrecisePosition(maxAcc, 10000, true)
                : await window.WeAdminGeo.acquirePosition({ forceRefresh: force, maxAccuracy: maxAcc });
            if (!pos || !pos.coords) {
                const err = new Error('Impossible d\'obtenir vos coordonnées GPS.');
                err.code = 2;
                throw err;
            }
            cachedCoords = {
                lat: pos.coords.latitude,
                lng: pos.coords.longitude,
                accuracy: pos.coords.accuracy,
                altitude: pos.coords.altitude ?? null,
                altitude_accuracy: pos.coords.altitudeAccuracy ?? null
            };
            return cachedCoords;
        }

        async function fetchQrToken(forceGps = false) {
            if (isPaused || isFetching) return;
            isFetching = true;

            let coords = null;
            try {
                coords = await acquireGpsCoords(forceGps);
            } catch (geoErr) {
                isFetching = false;
                loadingZone.classList.add('d-none');
                const guide = window.WeAdminGeo ? window.WeAdminGeo.getTroubleshootingGuide(geoErr?.code) : '';
                const msg = geoErr?.code === 1
                    ? 'Autorisation GPS refusée. La géolocalisation est strictement requise pour projeter ce QR Code.'
                    : (geoErr?.message || 'Signal GPS introuvable. Activez la localisation sur votre appareil et réessayez.');
                showError('Position GPS requise', msg, guide);
                return;
            }

            const payload = Object.assign({ session_id: sessionId }, coords);

            fetch('{{ route("api.cp.qr-token") }}', {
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
                isFetching = false;
                loadingZone.classList.add('d-none');

                if (status === 200 && body.token) {
                    errorZone.classList.add('d-none');
                    qrActiveZone.classList.remove('d-none');
                    qrActiveZone.style.display = 'flex';

                    const qrDim = Math.min(280, Math.floor(window.innerWidth * 0.72));

                    try {
                        if (!qrcodeObj) {
                            qrContainer.innerHTML = '';
                            qrcodeObj = new QRCode(qrContainer, {
                                text: body.token,
                                width: qrDim,
                                height: qrDim,
                                colorDark: '#000000',
                                colorLight: '#ffffff',
                                correctLevel: QRCode.CorrectLevel.M
                            });
                        } else {
                            qrcodeObj.clear();
                            qrcodeObj.makeCode(body.token);
                        }
                    } catch (qrErr) {
                        console.error('Erreur génération QRCode :', qrErr);
                    }

                    startCountdown(body.expires_in || 15);
                } else {
                    handleFetchError(body);
                }
            })
            .catch(err => {
                isFetching = false;
                loadingZone.classList.add('d-none');
                showError(
                    'Erreur de connexion',
                    'Impossible de joindre le serveur pour générer le code QR. Vérifiez votre connexion Internet.',
                    window.WeAdminGeo ? window.WeAdminGeo.getTroubleshootingGuide() : ''
                );
            });
        }

        function handleFetchError(body) {
            const guide = window.WeAdminGeo ? window.WeAdminGeo.getTroubleshootingGuide() : '';

            if (body && body.code === 'OUT_OF_ZONE') {
                showError('Hors du campus', body.message || 'Vous devez être localisé dans la salle ou à l\'ISIPA Shaumba.', guide);
            } else if (body && body.code === 'LOW_ACCURACY') {
                showError('Précision GPS faible', body.message || 'Précision insuffisante.', guide);
            } else {
                showError('Génération du code', (body && body.message) || 'La séance d\'activité n\'est plus disponible.', guide);
            }
        }

        function showError(title, message, guide) {
            loadingZone.classList.add('d-none');
            qrActiveZone.classList.add('d-none');
            qrActiveZone.style.display = 'none';
            errorTitle.textContent = title;
            errorMsg.textContent = message;
            if (guide) {
                errorGuide.innerHTML = guide;
                errorGuide.classList.remove('d-none');
            } else {
                errorGuide.classList.add('d-none');
            }
            errorZone.classList.remove('d-none');
        }

        function startCountdown(totalSeconds) {
            clearInterval(countdownInterval);
            let remaining = totalSeconds;

            function updateBar() {
                timerText.textContent = remaining;
                const pct = (remaining / totalSeconds) * 100;
                progressFill.style.width = pct + '%';
            }

            updateBar();
            countdownInterval = setInterval(() => {
                remaining--;
                if (remaining <= 0) {
                    clearInterval(countdownInterval);
                    fetchQrToken();
                } else {
                    updateBar();
                }
            }, 1000);
        }

        function toggleFullScreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(() => {});
            } else if (document.exitFullscreen) {
                document.exitFullscreen().catch(() => {});
            }
        }

        // Si la permission est déjà accordée, on tente immédiatement ; sinon on attend le clic utilisateur (obligatoire sur Safari/Firefox/Phoenix)
        if (window.WeAdminGeo) {
            window.WeAdminGeo.getPermissionState().then(state => {
                if (state === 'granted') {
                    startStrictGpsProjection();
                }
            });
        }
    });
    </script>
    @endif
</body>
</html>
