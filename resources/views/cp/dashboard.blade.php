@extends('layouts.app')

@section('title', 'Tableau de bord - Chef de Promotion - WeAdmin')
@section('page-title', 'Tableau de bord - Chef de Promotion')


@section('content')
@include('components.teams-card')

<div class="row g-2 g-md-3 mb-4 align-items-start">
    @php
        if ($activeSession) {
            $scansCount = $stats['total_scans'] ?? 0;
            $scansSub = "Séance d'aujourd'hui";
            $confirmedCount = $stats['confirmed_scans'] ?? 0;
            $confirmedSub = "Présences séance active";
        } else {
            $scansCount = $personalStats['counted_sessions'] ?? 0;
            $scansSub = $scansCount > 0 ? "Séance(s) effectuée(s)" : "Séance d'aujourd'hui";
            $confirmedCount = $personalStats['confirmed_count'] ?? 0;
            $confirmedSub = "Présence(s) validée(s)";
        }

        $pendingCount = $stats['pending_scans'] ?? 0;

        $lastHistory = !empty($personalStats['history']) ? end($personalStats['history']) : null;
        $lastScore = $lastHistory && $lastHistory['score'] !== null ? number_format($lastHistory['score'], 1) : ($personalStats['average_score'] > 0 ? number_format($personalStats['average_score'], 1) : '-');
        $totalCumul = $personalStats['total_score'] ?? 0;
        $maxPossible = ($personalStats['counted_sessions'] ?? 0) * 10;
    @endphp

    <!-- InfoBox 1 : Scans enregistrés -->
    <div class="col-6 col-xl-3">
        <div class="info-box">
            <span class="info-box-icon bg-primary">
                <i class="bi bi-qr-code-scan"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">Scans enregistrés</span>
                <span class="info-box-number">{{ $scansCount }}</span>
                <span class="info-box-sub">{{ $scansSub }}</span>
            </div>
        </div>
    </div>

    <!-- InfoBox 2 : En attente de validation -->
    <div class="col-6 col-xl-3">
        <div class="info-box">
            <span class="info-box-icon bg-warning">
                <i class="bi bi-hourglass-split"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">En attente</span>
                <span class="info-box-number" style="color: var(--bs-warning-text-emphasis, #997404);">{{ $pendingCount }}</span>
                <span class="info-box-sub">À confirmer par titulaire</span>
            </div>
        </div>
    </div>

    <!-- InfoBox 3 : Confirmés à l'appel -->
    <div class="col-6 col-xl-3">
        <div class="info-box">
            <span class="info-box-icon bg-success">
                <i class="bi bi-check-circle-fill"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">Confirmés</span>
                <span class="info-box-number" style="color: var(--bs-success-text-emphasis, #0a5c36);">{{ $confirmedCount }}</span>
                <span class="info-box-sub">{{ $confirmedSub }}</span>
            </div>
        </div>
    </div>

    <!-- InfoBox 4 : Ma cote à la une & Cumul points (CP/CPA) -->
    <div class="col-6 col-xl-3">
        <div class="info-box" style="border-left: 4px solid #6f42c1;">
            <span class="info-box-icon" style="background: linear-gradient(135deg, #6f42c1, #0d6efd); color: #fff;">
                <i class="bi bi-star-fill"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">Ma cote à la une</span>
                <span class="info-box-number" style="color: #6f42c1;">
                    {{ $lastScore }}<small style="font-size: 0.95rem; font-weight: 500;">/10</small>
                </span>
                <span class="info-box-sub text-truncate">
                    Cumul : <strong>{{ $totalCumul }}</strong>{{ $maxPossible > 0 ? " / {$maxPossible} pts" : ' pts' }}
                </span>
            </div>
        </div>
    </div>
</div>

<!-- === Carte Nouvelle Fonctionnalité : Activités & Séances Autonomes CP / Département === -->
<div class="card-adminlte mb-4 border-start border-4 border-info shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="card-title mb-0">
            <i class="bi bi-calendar2-range-fill text-info me-1"></i>
            <strong>Séances d'Activités & Autres Cours (Département / CP)</strong>
            <span class="badge bg-primary ms-2">Nouveau</span>
        </div>
        <div>
            <a href="{{ route('cp.activities.index') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle me-1"></i> Gérer / Ouvrir une séance d'activité
            </a>
        </div>
    </div>
    <div class="card-body">
        @if(isset($activeActivitySession) && $activeActivitySession)
            <div class="d-flex flex-wrap justify-content-between align-items-center bg-light p-3 rounded border">
                <div>
                    <span class="badge bg-success mb-1">
                        <span class="spinner-grow spinner-grow-sm me-1" role="status" style="width: .5rem; height: .5rem;"></span>
                        Séance d'activité en cours
                    </span>
                    <h5 class="fw-bold mb-1 text-primary">{{ $activeActivitySession->course->title }}</h5>
                    <span class="small text-muted">
                        <i class="bi bi-clock me-1"></i> Début : <strong>{{ $activeActivitySession->starts_at->format('H:i') }}</strong> — Fin : <strong>{{ $activeActivitySession->ends_at->format('H:i') }}</strong>
                        @if($activeActivitySession->lat && $activeActivitySession->lng)
                            &nbsp;|&nbsp; <i class="bi bi-geo-alt-fill text-danger me-1"></i> Position GPS capturée (rayon {{ (int)$activeActivitySession->radius_m }}m)
                        @endif
                    </span>
                </div>
                <div class="mt-2 mt-md-0 d-flex gap-2">
                    <a href="{{ route('cp.activities.today') }}" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-list-check me-1"></i> Appel & Validation
                    </a>
                    <a href="{{ route('cp.activities.qr') }}" class="btn btn-success btn-sm">
                        <i class="bi bi-qr-code me-1"></i> Projeter QR
                    </a>
                </div>
            </div>
        @else
            <div class="d-flex flex-wrap justify-content-between align-items-center text-muted">
                <div>
                    <i class="bi bi-info-circle me-1 text-info"></i>
                    Vous pouvez ouvrir une séance indépendante pour d'autres cours ou activités départementales. Les étudiants scanneront votre QR code et vous validerez l'appel sans affecter le cours du professeur titulaire.
                </div>
                <a href="{{ route('cp.activities.index') }}" class="btn btn-outline-primary btn-sm mt-2 mt-md-0">
                    <i class="bi bi-calendar-plus me-1"></i> Configurer une séance
                </a>
            </div>
        @endif
    </div>
</div>

<div class="row g-4 align-items-start">
    <!-- Action directe : Projeter le QR -->
    <div class="col-lg-5">
        <div class="card-adminlte">
            <div class="card-header">
                <div class="card-title">
                    <i class="bi bi-broadcast text-danger"></i>
                    Séance en direct
                </div>
            </div>
            <div class="card-body">
                @if($activeSession)
                    <div>
                        <span class="badge bg-success mb-2">
                            <span class="spinner-grow spinner-grow-sm me-1" role="status" style="width: .6rem; height: .6rem;"></span>
                            Scans ouverts
                        </span>
                        <h5 class="fw-bold text-primary mt-2">{{ $activeSession->course->title }}</h5>
                        <p class="small text-muted mb-3">
                            <i class="bi bi-clock me-1"></i> Début : <strong>{{ $activeSession->starts_at->format('H:i') }}</strong>
                            &nbsp;|&nbsp; Fin : <strong>{{ $activeSession->ends_at->format('H:i') }}</strong>
                        </p>
                        <div class="alert alert-light border small text-muted py-2">
                            <i class="bi bi-info-circle me-1"></i>
                            Cliquez ci-dessous pour afficher le QR code dynamique aux étudiants dans la salle.
                        </div>
                    </div>
                    <a href="{{ route('cp.qr') }}" class="btn btn-primary w-100 py-2">
                        <i class="bi bi-qr-code me-1"></i> Ouvrir l'écran de projection QR
                    </a>
                @else
                    <div class="text-center py-4">
                        <i class="bi bi-moon-stars display-4 text-muted mb-3"></i>
                        <h6 class="fw-bold">Aucune séance ouverte</h6>
                        <p class="small text-muted mb-0">Le titulaire n'a pas encore ouvert les scans pour aujourd'hui.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Derniers scans enregistrés -->
    <div class="col-lg-7">
        <div class="card-adminlte">
            <div class="card-header">
                <div class="card-title">
                    <i class="bi bi-clock-history text-primary"></i>
                    Derniers scans
                </div>
                <div class="card-tools">
                    <a href="{{ route('cp.today') }}" class="btn btn-outline-secondary btn-sm">
                        Voir tout <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Nom</th>
                                <th>Postnom</th>
                                <th>Prénom</th>
                                <th>Heure de scan</th>
                                <th>Cote estimée</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($todayAttendances as $att)
                                <tr>
                                    <td class="fw-semibold">{{ $att->student->last_name }}</td>
                                    <td>{{ $att->student->middle_name ?? '-' }}</td>
                                    <td>{{ $att->student->first_name }}</td>
                                    <td>{{ $att->arrived_at->format('H:i:s') }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $att->score }}/10</span></td>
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
                                    <td colspan="6" class="text-center py-4 text-muted small">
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
</div>
@endsection
