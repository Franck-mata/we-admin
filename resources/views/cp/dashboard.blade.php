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
@php
    $currentCourse = \App\Models\Course::first();
@endphp
<!-- En-tête cours et promotion -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3 bg-white p-3 rounded shadow-sm border-0">
    <div class="d-flex align-items-center gap-3">
        <div class="rounded-3 bg-primary-subtle text-primary p-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
            <i class="bi bi-mortarboard-fill fs-4"></i>
        </div>
        <div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h5 class="fw-bold text-dark mb-0">{{ $currentCourse?->title ?? 'Programmation Web & Bases de Données' }}</h5>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                    {{ $currentCourse?->code ?? 'DEV-301' }}
                </span>
            </div>
            <div class="text-muted small mt-1">
                <i class="bi bi-people me-1"></i> Promotion : <strong class="text-dark">{{ $currentCourse?->promotion ?? 'L2 LMD Génie Logiciel' }}</strong>
                &bull; Titulaire : <strong>{{ $currentCourse?->teacher_name ?? 'Professeur Titulaire' }}</strong>
            </div>
        </div>
    </div>
    <div>
        <a href="{{ route('profile.show') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-person-circle me-1"></i> Mon Profil
        </a>
    </div>
</div>

<div class="row g-3 mb-4 align-items-start">
    <!-- Stat 1 : Scans du jour (hauteur indépendante) -->
    <div class="col-sm-6 col-xl-4">
        <div class="card shadow-sm border-0">
            <div class="card-body p-3 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Scans enregistrés</div>
                    <div class="fs-2 fw-bold text-dark mt-1">{{ $stats['total_scans'] }}</div>
                    <div class="text-muted small">Séance d'aujourd'hui</div>
                </div>
                <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                    <i class="bi bi-qr-code-scan fs-3"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Stat 2 : En attente (hauteur indépendante) -->
    <div class="col-sm-6 col-xl-4">
        <div class="card shadow-sm border-0">
            <div class="card-body p-3 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">En attente de validation</div>
                    <div class="fs-2 fw-bold text-warning mt-1">{{ $stats['pending_scans'] }}</div>
                    <div class="text-muted small">À confirmer par le titulaire</div>
                </div>
                <div class="rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                    <i class="bi bi-hourglass-split fs-3"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Stat 3 : Confirmés (hauteur indépendante) -->
    <div class="col-sm-6 col-xl-4">
        <div class="card shadow-sm border-0">
            <div class="card-body p-3 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Confirmés à l'appel</div>
                    <div class="fs-2 fw-bold text-success mt-1">{{ $stats['confirmed_scans'] }}</div>
                    <div class="text-muted small">Présences validées</div>
                </div>
                <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                    <i class="bi bi-check-circle-fill fs-3"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 align-items-start">
    <!-- Action directe : Projeter le QR (hauteur indépendante de la table) -->
    <div class="col-lg-5">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 border-0">
                <h5 class="mb-0 fw-bold"><i class="bi bi-broadcast text-danger me-2"></i>Séance en direct</h5>
            </div>
            <div class="card-body">
                @if($activeSession)
                    <div>
                        <span class="badge bg-success mb-2">Scans ouverts</span>
                        <h5 class="fw-bold text-primary">{{ $activeSession->course->title }}</h5>
                        <p class="small text-muted mb-3">
                            <i class="bi bi-clock me-1"></i> Début du cours : <strong>{{ $activeSession->starts_at->format('H:i') }}</strong> | 
                            Fin : <strong>{{ $activeSession->ends_at->format('H:i') }}</strong>
                        </p>
                        <div class="alert alert-light border small text-muted">
                            <i class="bi bi-info-circle me-1"></i> Cliquez sur le bouton ci-dessous pour afficher le QR code dynamique aux étudiants dans la salle.
                        </div>
                    </div>
                    <a href="{{ route('cp.qr') }}" class="btn btn-primary w-100 py-2">
                        <i class="bi bi-qr-code me-1"></i> Ouvrir l'écran de projection QR
                    </a>
                @else
                    <div class="text-center py-4 my-auto">
                        <i class="bi bi-moon-stars display-4 text-muted mb-3"></i>
                        <h6 class="fw-bold">Aucune séance ouverte</h6>
                        <p class="small text-muted mb-0">Le titulaire n'a pas encore ouvert les scans pour aujourd'hui.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Derniers scans enregistrés (hauteur indépendante) -->
    <div class="col-lg-7">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold"><i class="bi bi-clock-history text-primary me-2"></i>Derniers scans</h5>
                <a href="{{ route('cp.today') }}" class="btn btn-outline-secondary btn-sm">
                    Voir tout <i class="bi bi-arrow-right"></i>
                </a>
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
                                    <td class="fw-bold">{{ $att->student->full_name }}</td>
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
