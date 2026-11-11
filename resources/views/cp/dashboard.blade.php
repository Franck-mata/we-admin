@extends('layouts.app')

@section('title', 'Tableau de bord - Chef de Promotion - WeAdmin')
@section('page-title', 'Tableau de bord - Chef de Promotion')

@section('sidebar-menu')
    <li class="nav-item">
        <a href="{{ route('cp.dashboard') }}" class="nav-link active">
            <i class="bi bi-speedometer2"></i> <span>Tableau de bord</span>
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('cp.qr') }}" class="nav-link">
            <i class="bi bi-qr-code"></i> <span>Projection QR Code</span>
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('cp.today') }}" class="nav-link">
            <i class="bi bi-list-check"></i> <span>Scans d'aujourd'hui</span>
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('cp.archive') }}" class="nav-link">
            <i class="bi bi-archive"></i> <span>Historique des séances</span>
        </a>
    </li>
@endsection

@section('content')
<div class="row g-3 mb-4 align-items-start">
    <!-- InfoBox 1 : Scans enregistrés -->
    <div class="col-sm-6 col-xl-4">
        <div class="info-box">
            <span class="info-box-icon bg-primary">
                <i class="bi bi-qr-code-scan"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">Scans enregistrés</span>
                <span class="info-box-number">{{ $stats['total_scans'] }}</span>
                <span class="info-box-sub">Séance d'aujourd'hui</span>
            </div>
        </div>
    </div>

    <!-- InfoBox 2 : En attente de validation -->
    <div class="col-sm-6 col-xl-4">
        <div class="info-box">
            <span class="info-box-icon bg-warning">
                <i class="bi bi-hourglass-split"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">En attente de validation</span>
                <span class="info-box-number" style="color: var(--bs-warning-text-emphasis, #997404);">{{ $stats['pending_scans'] }}</span>
                <span class="info-box-sub">À confirmer par le titulaire</span>
            </div>
        </div>
    </div>

    <!-- InfoBox 3 : Confirmés à l'appel -->
    <div class="col-sm-6 col-xl-4">
        <div class="info-box">
            <span class="info-box-icon bg-success">
                <i class="bi bi-check-circle-fill"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">Confirmés à l'appel</span>
                <span class="info-box-number" style="color: var(--bs-success-text-emphasis, #0a5c36);">{{ $stats['confirmed_scans'] }}</span>
                <span class="info-box-sub">Présences validées</span>
            </div>
        </div>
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
                                <th>Étudiant</th>
                                <th>Heure de scan</th>
                                <th>Cote estimée</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($todayAttendances as $att)
                                <tr>
                                    <td class="fw-semibold">{{ $att->student->full_name }}</td>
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
                                    <td colspan="4" class="text-center py-4 text-muted small">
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
