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
                        <button type="button" id="start-scan-btn" class="btn btn-primary btn-lg px-4 mb-3">
                            <i class="bi bi-camera-video-fill me-1"></i> Démarrer la caméra
                        </button>
                    </div>

                    <!-- Viseur Caméra interactif -->
                    <div id="scanner-view-step" class="d-none">
                        <div id="reader" style="width: 100%; max-width: 450px; margin: 0 auto; min-height: 280px; border-radius: 8px; overflow: hidden;" class="bg-black"></div>

                        <div class="mt-3 small text-muted">
                            Pointez la caméra vers le QR code projeté en salle.
                        </div>

                        <!-- Bouton Lampe torche si supportée -->
                        <div id="torch-container" class="mt-2 d-none">
                            <button type="button" id="torch-btn" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-flashlight"></i> Éclairer / Torche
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

    let html5QrCode = null;
    let isProcessing = false;

    startScanBtn.addEventListener('click', startCamera);
    scanRetryBtn.addEventListener('click', () => {
        scanErrorStep.classList.add('d-none');
        startCamera();
    });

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

    function startCamera() {
        startStep.classList.add('d-none');
        scanErrorStep.classList.add('d-none');
        scannerViewStep.classList.remove('d-none');

        if (!html5QrCode) {
            html5QrCode = new Html5Qrcode("reader");
        }

        const config = {
            fps: 10,
            qrbox: { width: 250, height: 250 },
            aspectRatio: 1.0
        };

        html5QrCode.start(
            { facingMode: "environment" },
            config,
            onQrCodeScanned,
            (errorMessage) => { /* scanning */ }
        ).catch(err => {
            scannerViewStep.classList.add('d-none');
            const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
            let guide = '';
            if (isIOS) {
                guide = 'Sur Safari iOS : vérifiez que l\'accès à l\'appareil photo est autorisé dans Réglages > Safari > Appareil photo. Si l\'application est sur l\'écran d\'accueil, utilisez le bouton « Téléverser une photo » ci-dessous.';
            } else {
                guide = 'Sur Android : autorisez l\'accès à la caméra dans les paramètres du site dans Chrome.';
            }
            showScanError('Accès caméra refusé', 'Impossible d\'accéder à l\'appareil photo.', guide);
        });
    }

    function onQrCodeScanned(qrCodeMessage) {
        if (isProcessing) return;
        isProcessing = true;

        if (html5QrCode && html5QrCode.isScanning) {
            html5QrCode.stop().catch(console.error);
        }

        scannerViewStep.classList.add('d-none');
        submittingStep.classList.remove('d-none');

        // Récupération de la position GPS en temps réel
        if (!navigator.geolocation) {
            sendScan(qrCodeMessage, null, null, null);
            return;
        }

        navigator.geolocation.getCurrentPosition(
            function (pos) {
                sendScan(qrCodeMessage, pos.coords.latitude, pos.coords.longitude, pos.coords.accuracy);
            },
            function (geoErr) {
                // Envoi même sans GPS pour que le serveur renvoie l'erreur GEO_MISSING explicite
                sendScan(qrCodeMessage, null, null, null);
            },
            { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
        );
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
        .then(response => response.json().then(data => ({ status: response.status, body: data })))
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
            showScanError('Erreur de connexion', 'Impossible de contacter le serveur. Vérifiez votre connexion Internet.', '');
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

