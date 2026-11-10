@extends('layouts.app')

@section('title', 'Mon espace étudiant - WeAdmin')
@section('page-title', 'Mon tableau de bord')

@section('sidebar-menu')
    <li class="nav-item">
        <a href="{{ route('student.dashboard') }}" class="nav-link active">
            <i class="bi bi-speedometer2"></i> <span>Mon tableau de bord</span>
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('student.scan') }}" class="nav-link">
            <i class="bi bi-qr-code-scan"></i> <span>Scanner le QR Code</span>
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('student.history') }}" class="nav-link">
            <i class="bi bi-clock-history"></i> <span>Historique de présence</span>
        </a>
    </li>
@endsection

@section('content')
@php
    $currentCourse = \App\Models\Course::first();
@endphp
<!-- En-tête cours et promotion pour l'étudiant -->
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

<!-- Bannière d'action Séance en direct -->
<div class="row mb-4">
    <div class="col-12">
        @if($activeSession)
            @if($hasScannedActiveSession)
                <div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center shadow-sm border-0">
                    <div>
                        <h6 class="alert-heading mb-1"><i class="bi bi-check-circle-fill me-1"></i> Présence enregistrée pour la séance d'aujourd'hui</h6>
                        <span class="small">Votre scan a été reçu et est en cours de validation par le titulaire.</span>
                    </div>
                    <a href="{{ route('student.history') }}" class="btn btn-outline-success btn-sm mt-2 mt-md-0">
                        Consulter mon historique
                    </a>
                </div>
            @else
                <div class="alert alert-primary d-flex flex-wrap justify-content-between align-items-center shadow-sm border-0">
                    <div>
                        <h6 class="alert-heading mb-1"><i class="bi bi-broadcast me-1"></i> Séance en cours : {{ $activeSession->course->title }}</h6>
                        <span class="small">Les scans sont ouverts jusqu'à {{ $activeSession->ends_at->format('H:i') }}. Validez votre présence sans tarder !</span>
                    </div>
                    <a href="{{ route('student.scan') }}" class="btn btn-light fw-bold text-primary shadow-sm mt-2 mt-md-0">
                        <i class="bi bi-qr-code-scan me-1"></i> Scanner maintenant
                    </a>
                </div>
            @endif
        @else
            <div class="alert alert-secondary d-flex justify-content-between align-items-center shadow-sm border-0">
                <div>
                    <i class="bi bi-moon-stars me-1"></i> Aucune séance n'est actuellement ouverte pour les scans.
                </div>
                <button class="btn btn-secondary btn-sm" disabled>
                    <i class="bi bi-qr-code-scan me-1"></i> Scanner fermé
                </button>
            </div>
        @endif
    </div>
</div>

<!-- === ADMINLTE InfoBox : 5 indicateurs étudiant === -->
<div class="row g-3 mb-4 align-items-start">
    <!-- InfoBox grande : Moyenne /10 + taux d'assiduité -->
    <div class="col-sm-6 col-xl-4">
        <div class="info-box">
            <span class="info-box-icon bg-primary">
                <i class="bi bi-trophy-fill"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">Moyenne de ponctualité</span>
                <span class="info-box-number">{{ number_format($stats['average_score'], 1) }}<small style="font-size: 1rem; font-weight: 500;">/10</small></span>
                <span class="info-box-sub">Taux d'assiduité : <strong>{{ $stats['attendance_rate'] }}%</strong></span>
            </div>
        </div>
    </div>

    <!-- InfoBox : À l'heure -->
    <div class="col-sm-6 col-xl-2">
        <div class="info-box">
            <span class="info-box-icon bg-success" style="width: 65px; min-width: 65px; font-size: 1.4rem;">
                <i class="bi bi-check-circle-fill"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">À l'heure</span>
                <span class="info-box-number" style="font-size: 1.3rem; color: var(--bs-success-text-emphasis, #0a5c36);">{{ $stats['on_time_count'] }}</span>
                <span class="info-box-sub">Cote : 10/10</span>
            </div>
        </div>
    </div>

    <!-- InfoBox : En retard -->
    <div class="col-sm-6 col-xl-2">
        <div class="info-box">
            <span class="info-box-icon bg-warning" style="width: 65px; min-width: 65px; font-size: 1.4rem;">
                <i class="bi bi-clock-history"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">En retard</span>
                <span class="info-box-number" style="font-size: 1.3rem; color: var(--bs-warning-text-emphasis, #997404);">{{ $stats['late_count'] }}</span>
                <span class="info-box-sub">Cote &lt; 10</span>
            </div>
        </div>
    </div>

    <!-- InfoBox : Justifiées -->
    <div class="col-sm-6 col-xl-2">
        <div class="info-box">
            <span class="info-box-icon bg-info" style="width: 65px; min-width: 65px; font-size: 1.4rem;">
                <i class="bi bi-file-earmark-medical"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">Justifiées</span>
                <span class="info-box-number" style="font-size: 1.3rem; color: var(--bs-info-text-emphasis, #055160);">{{ $stats['justified_count'] }}</span>
                <span class="info-box-sub">Neutres (RM-19)</span>
            </div>
        </div>
    </div>

    <!-- InfoBox : Non justifiées -->
    <div class="col-sm-6 col-xl-2">
        <div class="info-box">
            <span class="info-box-icon bg-danger" style="width: 65px; min-width: 65px; font-size: 1.4rem;">
                <i class="bi bi-x-circle"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">Non justifiées</span>
                <span class="info-box-number" style="font-size: 1.3rem; color: var(--bs-danger-text-emphasis, #842029);">{{ $stats['unjustified_count'] }}</span>
                <span class="info-box-sub">Pèsent 0 (RM-13)</span>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 align-items-start">
    <!-- AdminLTE Card : Évolution des cotes -->
    <div class="col-lg-8">
        <div class="card-adminlte">
            <div class="card-header">
                <div class="card-title">
                    <i class="bi bi-graph-up text-primary"></i>
                    Évolution de mes cotes de présence
                </div>
            </div>
            <div class="card-body">
                @if(count($stats['history']) > 0)
                    <div style="height: 260px;">
                        <canvas id="scoresChart"></canvas>
                    </div>
                @else
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-calendar-x fs-2 d-block mb-2 text-secondary opacity-50"></i>
                        Aucune séance comptabilisée pour l'instant.
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- AdminLTE Card : Répartition globale -->
    <div class="col-lg-4">
        <div class="card-adminlte">
            <div class="card-header">
                <div class="card-title">
                    <i class="bi bi-pie-chart text-primary"></i>
                    Répartition de mes séances
                </div>
            </div>
            <div class="card-body d-flex flex-column justify-content-center">
                @if($stats['counted_sessions'] > 0 || $stats['justified_count'] > 0)
                    <div style="height: 220px;">
                        <canvas id="breakdownChart"></canvas>
                    </div>
                @else
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-pie-chart fs-2 d-block mb-2 text-secondary opacity-50"></i>
                        Pas encore de données.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/chart.umd.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    @if(count($stats['history']) > 0)
        const historyData = @json($stats['history']);
        const labels = historyData.map(h => h.date);
        const scores = historyData.map(h => h.score !== null ? h.score : 0);

        const ctxScores = document.getElementById('scoresChart');
        if (ctxScores) {
            new Chart(ctxScores, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Cote obtenue (/10)',
                        data: scores,
                        borderColor: '#007bff',
                        backgroundColor: 'rgba(0, 123, 255, 0.1)',
                        tension: 0.3,
                        fill: true,
                        pointBackgroundColor: '#007bff',
                        pointRadius: 5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { min: 0, max: 10, ticks: { stepSize: 2 } }
                    }
                }
            });
        }

        const ctxPie = document.getElementById('breakdownChart');
        if (ctxPie) {
            new Chart(ctxPie, {
                type: 'doughnut',
                data: {
                    labels: ['À l\'heure', 'En retard', 'Justifié', 'Non justifié'],
                    datasets: [{
                        data: [
                            {{ $stats['on_time_count'] }},
                            {{ $stats['late_count'] }},
                            {{ $stats['justified_count'] }},
                            {{ $stats['unjustified_count'] }}
                        ],
                        backgroundColor: ['#28a745', '#ffc107', '#17a2b8', '#dc3545']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' }
                    }
                }
            });
        }
    @endif
});
</script>
@endpush
