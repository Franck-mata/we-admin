@extends('layouts.app')

@section('title', 'Scanner le QR Code - WeAdmin')
@section('page-title', 'Scanner le QR Code')

@section('sidebar-menu')
    <li class="nav-item">
        <a href="{{ route('student.dashboard') }}" class="nav-link">
            <i class="bi bi-speedometer2"></i> Mon tableau de bord
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('student.scan') }}" class="nav-link active">
            <i class="bi bi-qr-code-scan"></i> Scanner le QR Code
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('student.history') }}" class="nav-link">
            <i class="bi bi-clock-history"></i> Historique de présence
        </a>
    </li>
@endsection

@push('styles')
<style>
    #reader {
        width: 100% !important;
        max-width: 450px;
        margin: 0 auto;
        min-height: 280px;
        background-color: #1a1a1a;
        border-radius: 8px;
        overflow: hidden;
        position: relative;
    }
    #reader video {
        width: 100% !important;
        height: auto !important;
        max-height: 380px !important;
        object-fit: cover !important;
        border-radius: 8px !important;
    }
</style>
@endpush

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7 col-md-9">
        @if(!$activeSession)
            <div class="card shadow-sm border-0 text-center py-5">
                <div class="card-body">
                    <div class="display-4 text-muted mb-3"><i class="bi bi-lock-fill"></i></div>
                    <h5 class="fw-bold">Scans fermés</h5>
                    <p class="text-muted small mb-4">
                        Aucune séance de cours n'est actuellement ouverte pour la prise des présences (RM-12).
                    </p>
                    <a href="{{ route('student.dashboard') }}" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i> Retour à mon tableau de bord
                    </a>
                </div>
            </div>
        @else
            <div class="card shadow-sm border-0 text-center">
                <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
                    <span class="fw-bold"><i class="bi bi-camera me-2"></i>Lecteur QR de présence</span>
                    <span class="badge bg-success">Séance en direct</span>
                </div>
                <div class="card-body p-4">
                    <!-- Écran initial : geste utilisateur pour démarrer la caméra (Section 11.2) -->
                    <div id="start-step">
                        <div class="mb-3 text-primary display-4">
                            <i class="bi bi-qr-code-scan"></i>
                        </div>
                        <h5 class="fw-bold mb-2">{{ $activeSession->course->title }}</h5>
                        <p class="text-muted small mb-4">
                            Pour valider votre présence, autorisez l'accès à votre <strong>caméra</strong> et à votre <strong>position GPS</strong> (à l'ISIPA Shaumba).
                        </p>
                        <button type="button" id="start-scan-btn" class="btn btn-primary btn-lg px-4 mb-3 shadow-sm">
                            <i class="bi bi-camera-video-fill me-1"></i> Démarrer la caméra
                        </button>
                    </div>

                    <!-- Viseur Caméra interactif -->
                    <div id="scanner-view-step" class="d-none">
                        <div id="reader" class="shadow-sm">
                            <div id="camera-loading" class="py-5 text-center text-white">
                                <div class="spinner-border text-primary mb-2" role="status"></div>
                                <div class="small">Démarrage de la caméra...</div>
                            </div>
                        </div>

                        <div class="mt-3 small text-muted">
                            Pointez la caméra vers le QR code projeté en salle.
                        </div>

                        <!-- Outils caméra : Torche, Changement d'objectif et Fermeture -->
                        <div class="mt-2 d-flex justify-content-center gap-2 flex-wrap">
                            <button type="button" id="switch-cam-btn" class="btn btn-sm btn-outline-primary d-none">
                                <i class="bi bi-arrow-repeat me-1"></i> Changer de caméra
                            </button>
                            <button type="button" id="scan-stop-btn" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-x-circle me-1"></i> Arrêter
                            </button>
                        </div>
                    </div>

                    <!-- Envoi / Validation du scan en cours -->
                    <div id="submitting-step" class="d-none py-4">
                        <div class="spinner-border text-primary mb-3" role="status"></div>
                        <h6 class="fw-bold">Validation de votre présence par le serveur...</h6>
                        <div class="small text-muted">Vérification de la signature du QR et de votre position GPS.</div>
                    </div>

                    <!-- Succès du scan -->
                    <div id="success-step" class="d-none py-4 text-center">
                        <div class="display-3 text-success mb-3"><i class="bi bi-check-circle-fill"></i></div>
                        <h4 class="fw-bold text-success mb-2">Présence enregistrée !</h4>
                        <p class="text-muted small mb-2" id="success-message">
                            En attente de confirmation par le titulaire lors de l'appel.
                        </p>
                        <div class="badge bg-primary fs-6 mb-4" id="success-score">Cote calculée : 10/10</div>
                        <div>
                            <a href="{{ route('student.dashboard') }}" class="btn btn-primary px-4">
                                Accéder à mon tableau de bord
                            </a>
                        </div>
                    </div>

                    <!-- Erreurs et guide plateformes iOS / Android (Section 11.3 & 11.4) -->
                    <div id="scan-error-step" class="d-none text-start alert alert-danger p-3 my-3">
                        <div class="d-flex align-items-center mb-2">
                            <i class="bi bi-exclamation-triangle-fill fs-4 me-2"></i>
                            <strong id="scan-error-title">Erreur de validation</strong>
                        </div>
                        <p id="scan-error-msg" class="mb-2 small"></p>
                        <div id="scan-error-guide" class="small bg-white p-2 rounded border text-muted mb-3 d-none"></div>

                        <div class="d-flex gap-2 justify-content-center">
                            <button type="button" id="scan-retry-btn" class="btn btn-danger btn-sm">
                                <i class="bi bi-arrow-clockwise me-1"></i> Réessayer
                            </button>
                        </div>
                    </div>

                    <!-- Plan de secours obligatoire : Photo du QR (Section 11.2) -->
                    <div class="mt-4 pt-3 border-top">
                        <div class="small text-muted mb-2">Un problème avec votre caméra ?</div>
                        <label class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-image me-1"></i> Téléverser une photo du QR
                            <input type="file" id="qr-input-file" accept="image/*" capture="environment" class="d-none">
                        </label>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/html5-qrcode.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    @if(!$activeSession)
        return;
    @endif

    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const startStep = document.getElementById('start-step');
    const scannerViewStep = document.getElementById('scanner-view-step');
    const submittingStep = document.getElementById('submitting-step');
    const successStep = document.getElementById('success-step');
    const scanErrorStep = document.getElementById('scan-error-step');
    const scanErrorTitle = document.getElementById('scan-error-title');
    const scanErrorMsg = document.getElementById('scan-error-msg');
    const scanErrorGuide = document.getElementById('scan-error-guide');
    const startScanBtn = document.getElementById('start-scan-btn');
    const scanRetryBtn = document.getElementById('scan-retry-btn');
    const qrInputFile = document.getElementById('qr-input-file');
    const successScore = document.getElementById('success-score');
    const successMessage = document.getElementById('success-message');
    const switchCamBtn = document.getElementById('switch-cam-btn');
    const scanStopBtn = document.getElementById('scan-stop-btn');
    const cameraLoading = document.getElementById('camera-loading');

    let html5QrCode = null;
    let isProcessing = false;
    let availableCameras = [];
    let currentCameraIndex = 0;

    startScanBtn.addEventListener('click', () => startCamera());
    scanRetryBtn.addEventListener('click', () => {
        scanErrorStep.classList.add('d-none');
        startCamera();
    });

    if (scanStopBtn) {
        scanStopBtn.addEventListener('click', async () => {
            if (html5QrCode && html5QrCode.isScanning) {
                try { await html5QrCode.stop(); } catch (e) {}
            }
            scannerViewStep.classList.add('d-none');
            startStep.classList.remove('d-none');
        });
    }

    if (switchCamBtn) {
        switchCamBtn.addEventListener('click', async () => {
            if (availableCameras.length < 2) return;
            currentCameraIndex = (currentCameraIndex + 1) % availableCameras.length;
            const nextCam = availableCameras[currentCameraIndex];
            if (html5QrCode && html5QrCode.isScanning) {
                try { await html5QrCode.stop(); } catch (e) {}
            }
            startCamera(nextCam.id);
        });
    }

    // Plan de secours : décodage d'une photo du QR
    qrInputFile.addEventListener('change', function (e) {
        if (!e.target.files || e.target.files.length === 0) return;
        const file = e.target.files[0];
        
        if (!html5QrCode) {
            html5QrCode = new Html5Qrcode("reader");
        }

        html5QrCode.scanFile(file, true)
            .then(decodedText => {
                onQrCodeScanned(decodedText);
            })
            .catch(err => {
                showScanError('Photo illisible', 'Impossible de détecter un QR code sur cette image. Assurez-vous que le code est net et bien cadré.', '');
            });
    });

    async function startCamera(preferredDeviceId = null) {
        if (!window.isSecureContext) {
            showScanError('Connexion sécurisée requise', 'Le navigateur bloque l’accès à la caméra et à la géolocalisation sur une connexion HTTP non sécurisée. Ouvrez le site en HTTPS : https://' + window.location.host, '');
            return;
        }

        startStep.classList.add('d-none');
        scanErrorStep.classList.add('d-none');
        scannerViewStep.classList.remove('d-none');
        if (cameraLoading) cameraLoading.classList.remove('d-none');

        try {
            // 1. Déclenchement explicite de l'autorisation caméra native (évite l'écran noir sur Android/iOS)
            if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                try {
                    const tempStream = await navigator.mediaDevices.getUserMedia({
                        video: { facingMode: { ideal: "environment" } },
                        audio: false
                    });
                    tempStream.getTracks().forEach(track => track.stop());
                } catch (permErr) {
                    console.warn('Autorisation caméra getUserMedia :', permErr);
                }
            }

            if (!html5QrCode) {
                html5QrCode = new Html5Qrcode("reader", { verbose: false });
            }

            // 2. Découverte des caméras physiques pour privilégier l'objectif arrière principal
            if (availableCameras.length === 0) {
                try {
                    availableCameras = await Html5Qrcode.getCameras();
                } catch (camErr) {
                    console.warn('Énumération caméras échouée :', camErr);
                }
            }

            let cameraChoice = { facingMode: "environment" };

            if (availableCameras && availableCameras.length > 0) {
                if (switchCamBtn && availableCameras.length > 1) {
                    switchCamBtn.classList.remove('d-none');
                }

                if (preferredDeviceId) {
                    cameraChoice = preferredDeviceId;
                } else {
                    const backCam = availableCameras.find(cam => 
                        /back|rear|arri[eè]re|environment/i.test(cam.label)
                    );
                    if (backCam) {
                        cameraChoice = backCam.id;
                        currentCameraIndex = availableCameras.indexOf(backCam);
                    } else {
                        currentCameraIndex = availableCameras.length - 1;
                        cameraChoice = availableCameras[currentCameraIndex].id;
                    }
                }
            }

            const qrBoxDim = Math.min(260, Math.floor(window.innerWidth * 0.72));
            const config = {
                fps: 15,
                qrbox: { width: qrBoxDim, height: qrBoxDim },
                aspectRatio: 1.0
            };

            await html5QrCode.start(
                cameraChoice,
                config,
                onQrCodeScanned,
                (errorMessage) => {
                    // Masquer le spinner de chargement dès les premières trames vidéo
                    if (cameraLoading && !cameraLoading.classList.contains('d-none')) {
                        cameraLoading.classList.add('d-none');
                    }
                }
            );

            if (cameraLoading) cameraLoading.classList.add('d-none');

        } catch (err) {
            console.error('Erreur lancement caméra :', err);
            scannerViewStep.classList.add('d-none');
            if (cameraLoading) cameraLoading.classList.add('d-none');

            const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
            let guide = '';
            if (isIOS) {
                guide = 'Sur Safari iOS : vérifiez que l\'accès à l\'appareil photo est autorisé dans Réglages > Safari > Appareil photo. Si l\'application est sur l\'écran d\'accueil, utilisez le bouton « Téléverser une photo » ci-dessous.';
            } else {
                guide = 'Sur Android : appuyez sur le bouton cadenas ou paramètres du site à gauche de l\'adresse > Autorisations > Caméra > Autoriser.';
            }
            showScanError('Accès caméra requis', 'Impossible d\'afficher la vidéo (' + (err.message || 'refus d\'accès') + ').', guide);
        }
    }

    function onQrCodeScanned(qrCodeMessage) {
        if (isProcessing) return;
        isProcessing = true;

        if (html5QrCode && html5QrCode.isScanning) {
            html5QrCode.stop().catch(console.error);
        }

        scannerViewStep.classList.add('d-none');
        submittingStep.classList.remove('d-none');

        window.WeAdminLocation.getPrecisePosition(Number(@json($activeSession->course->settings->geo_max_accuracy_m ?? 50)))
            .then(position => {
                sendScan(qrCodeMessage, position.coords.latitude, position.coords.longitude, position.coords.accuracy);
            })
            .catch(error => {
                submittingStep.classList.add('d-none');
                isProcessing = false;
                const message = error.message || 'Position GPS indisponible. Autorisez la localisation précise et réessayez.';
                showScanError('Position GPS indisponible', message, 'Activez la localisation précise pour ce site, puis réessayez à proximité du campus.');
            });
    }

    function sendScan(token, lat, lng, accuracy) {
        fetch('{{ route("api.student.scan") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                token: token,
                lat: lat,
                lng: lng,
                accuracy: accuracy
            })
        })
        .then(response => response.json()
            .catch(() => {
                throw new Error('Réponse serveur illisible. Rechargez la page et vérifiez que votre session est toujours active.');
            })
            .then(body => ({ status: response.status, body })))
        .then(({ status, body }) => {
            submittingStep.classList.add('d-none');
            isProcessing = false;

            if (status === 201 && body.success) {
                successStep.classList.remove('d-none');
                successScore.textContent = 'Cote estimée : ' + body.attendance.score + '/10';
                successMessage.textContent = body.message;
            } else {
                let guide = '';
                if (body.code === 'OUT_OF_ZONE' || body.code === 'LOW_ACCURACY') {
                    guide = 'Rapprochez-vous de l\'ISIPA Shaumba et activez la localisation de haute précision sur votre appareil.';
                }
                showScanError('Refus du serveur', body.message || 'Échec de validation.', guide);
            }
        })
        .catch(err => {
            submittingStep.classList.add('d-none');
            isProcessing = false;
            showScanError('Erreur de connexion', err.message || 'Impossible de contacter le serveur. Vérifiez votre connexion Internet.', '');
        });
    }

    function showScanError(title, message, guide) {
        scanErrorTitle.textContent = title;
        scanErrorMsg.textContent = message;
        if (guide) {
            scanErrorGuide.textContent = guide;
            scanErrorGuide.classList.remove('d-none');
        } else {
            scanErrorGuide.classList.add('d-none');
        }
        scanErrorStep.classList.remove('d-none');
    }
});
</script>
@endpush
