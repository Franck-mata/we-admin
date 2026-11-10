@extends('layouts.app')

@section('title', 'Tableau de bord - Titulaire - WeAdmin')
@section('page-title', 'Tableau de bord - Titulaire')

@section('sidebar-menu')
    <li class="nav-item">
        <a href="{{ route('teacher.dashboard') }}" class="nav-link active">
            <i class="bi bi-speedometer2"></i> <span>Tableau de bord</span>
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.today') }}" class="nav-link">
            <i class="bi bi-calendar-check"></i> <span>Appel d'aujourd'hui</span>
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.sessions.index') }}" class="nav-link">
            <i class="bi bi-clock-history"></i> <span>Séances</span>
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.students.index') }}" class="nav-link">
            <i class="bi bi-mortarboard-fill"></i> <span>Liste des étudiants</span>
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.cp-accounts.index') }}" class="nav-link">
            <i class="bi bi-people-fill"></i> <span>Comptes CP / CPA</span>
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.settings.edit') }}" class="nav-link">
            <i class="bi bi-gear-fill"></i> <span>Réglages du cours</span>
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.exports.index') }}" class="nav-link">
            <i class="bi bi-file-earmark-spreadsheet-fill"></i> <span>Exports</span>
        </a>
    </li>
@endsection

@section('content')
<!-- En-tête du cours et promotion -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3 bg-white p-3 rounded shadow-sm border-0">
    <div class="d-flex align-items-center gap-3">
        <div class="rounded-3 bg-primary-subtle text-primary p-3 d-flex align-items-center justify-content-center" style="width: 54px; height: 54px;">
            <i class="bi bi-mortarboard-fill fs-3"></i>
        </div>
        <div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h5 class="fw-bold text-dark mb-0">{{ $course?->title ?? 'Programmation Web & Bases de Données' }}</h5>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                    {{ $course?->code ?? 'DEV-301' }}
                </span>
            </div>
            <div class="text-muted small mt-1">
                <i class="bi bi-people me-1"></i> Promotion : <strong class="text-dark">{{ $course?->promotion ?? 'L2 LMD Génie Logiciel' }}</strong>
                &bull; <i class="bi bi-calendar3 ms-1 me-1"></i> Année : <strong>{{ $course?->academic_year ?? '2025-2026' }}</strong>
                &bull; <i class="bi bi-person-check ms-1 me-1"></i> <strong>{{ $totalStudentsCount }}</strong> étudiants inscrits
            </div>
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('teacher.settings.edit') }}" class="btn btn-outline-secondary btn-sm" title="Modifier les réglages du cours">
            <i class="bi bi-gear-fill me-1"></i> Réglages
        </a>
        <a href="{{ route('profile.show') }}" class="btn btn-outline-primary btn-sm" title="Mon Profil">
            <i class="bi bi-person-circle me-1"></i> Profil
        </a>
    </div>
</div>

<!-- Bannière d'état séance en direct -->
<div class="row mb-4">
    <div class="col-12">
        @if($activeSession)
            <div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center shadow-sm border-0">
                <div class="d-flex align-items-center gap-3">
                    <span class="spinner-grow spinner-grow-sm text-success" role="status"></span>
                    <div>
                        <h6 class="alert-heading fw-bold mb-0">Séance active en cours de diffusion</h6>
                        <span class="small">Scans ouverts de <strong>{{ $activeSession->opens_at->format('H:i') }}</strong> à <strong>{{ $activeSession->ends_at->format('H:i') }}</strong> (fin du cours à {{ $activeSession->ends_at->format('H:i') }})</span>
                    </div>
                </div>
                <div class="mt-2 mt-md-0 d-flex gap-2">
                    <a href="{{ route('teacher.today') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-check2-square me-1"></i> Ouvrir l'appel nominal
                    </a>
                </div>
            </div>
        @else
            <div class="alert alert-light border-0 shadow-sm d-flex flex-wrap justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2 text-muted">
                    <i class="bi bi-info-circle text-primary fs-5"></i>
                    <span>Aucune séance n'est actuellement en direct.</span>
                </div>
                <a href="{{ route('teacher.sessions.index') }}" class="btn btn-outline-primary btn-sm mt-2 mt-md-0">
                    <i class="bi bi-play-circle me-1"></i> Ouvrir ou programmer une séance
                </a>
            </div>
        @endif
    </div>
</div>

<!-- Synthèse des 4 indicateurs clés (tailles indépendantes) -->
<div class="row g-3 mb-4 align-items-start">
    <!-- Présences confirmées -->
    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0">
            <div class="card-body p-3 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Présences confirmées</div>
                    <div class="fs-2 fw-bold text-success mt-1">{{ $todayStats['confirmed_count'] }}</div>
                    <div class="small text-muted">{{ $todayStats['on_time_count'] }} à l'heure</div>
                </div>
                <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                    <i class="bi bi-person-check-fill fs-3"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Scans en attente -->
    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0">
            <div class="card-body p-3 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Scans en attente</div>
                    <div class="fs-2 fw-bold text-warning mt-1">{{ $todayStats['pending_count'] }}</div>
                    <div class="small text-muted">À valider lors de l'appel</div>
                </div>
                <div class="rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                    <i class="bi bi-hourglass-split fs-3"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Taux moyen global -->
    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0">
            <div class="card-body p-3 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Taux moyen global</div>
                    <div class="fs-2 fw-bold text-info mt-1">{{ $averageAttendanceRate }}%</div>
                    <div class="small text-muted">{{ $totalStudentsCount }} inscrits au cours</div>
                </div>
                <div class="rounded-circle bg-info-subtle text-info d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                    <i class="bi bi-pie-chart-fill fs-3"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Cote moyenne du jour -->
    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0">
            <div class="card-body p-3 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Cote moyenne du jour</div>
                    <div class="fs-2 fw-bold text-primary mt-1">{{ number_format($todayStats['average_score'], 1) }}/10</div>
                    <div class="small text-muted">{{ $todayStats['late_count'] }} retard(s) noté(s)</div>
                </div>
                <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                    <i class="bi bi-award-fill fs-3"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Section Graphiques & Diagrammes (Synthèse visuelle, hauteurs indépendantes) -->
<div class="row g-4 mb-4 align-items-start">
    <!-- Diagramme circulaire / Donut : Synthèse de la séance du jour -->
    <div class="col-lg-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 border-0">
                <h6 class="mb-0 fw-bold"><i class="bi bi-pie-chart text-primary me-2"></i>Synthèse de la séance</h6>
            </div>
            <div class="card-body d-flex flex-column align-items-center justify-content-center p-3">
                @php
                    $absentsToday = max(0, $totalStudentsCount - $todayStats['confirmed_count'] - $todayStats['pending_count']);
                    $hasSessionData = ($todayStats['confirmed_count'] + $todayStats['pending_count']) > 0;
                @endphp

                <div style="position: relative; height: 210px; width: 100%;">
                    <canvas id="todayStatusDonut"></canvas>
                </div>

                <!-- Légende descriptive sous le diagramme -->
                <div class="w-100 mt-3 pt-3 border-top">
                    <div class="row g-2 text-center small">
                        <div class="col-6 col-sm-3">
                            <span class="d-block fw-bold text-success">{{ $todayStats['on_time_count'] }}</span>
                            <span class="text-muted" style="font-size: 0.75rem;">À l'heure</span>
                        </div>
                        <div class="col-6 col-sm-3">
                            <span class="d-block fw-bold text-warning">{{ $todayStats['late_count'] }}</span>
                            <span class="text-muted" style="font-size: 0.75rem;">Retards</span>
                        </div>
                        <div class="col-6 col-sm-3">
                            <span class="d-block fw-bold text-info">{{ $todayStats['pending_count'] }}</span>
                            <span class="text-muted" style="font-size: 0.75rem;">En attente</span>
                        </div>
                        <div class="col-6 col-sm-3">
                            <span class="d-block fw-bold text-secondary">{{ $absentsToday }}</span>
                            <span class="text-muted" style="font-size: 0.75rem;">Non émargés</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Évolution de la présence par séance (courbe, hauteur indépendante) -->
    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold"><i class="bi bi-graph-up text-primary me-2"></i>Évolution du nombre de présents par séance</h6>
                <span class="badge bg-light text-muted border">Historique séances</span>
            </div>
            <div class="card-body">
                @if($sessionTrend->count() > 0)
                    <div style="height: 250px;">
                        <canvas id="trendChart"></canvas>
                    </div>
                @else
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-bar-chart fs-1 d-block mb-2 text-secondary opacity-50"></i>
                        Les données d'évolution s'afficheront ici après la première séance terminée.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Classement des étudiants les plus réguliers (Top 5 - RM-14) : sans colonnes Rang ni Absences -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
        <div>
            <h6 class="mb-0 fw-bold"><i class="bi bi-trophy-fill text-warning me-2"></i>Étudiants les plus réguliers</h6>
            <small class="text-muted">Top assiduité et ponctualité sur l'ensemble des séances</small>
        </div>
        <a href="{{ route('teacher.students.index') }}" class="btn btn-outline-primary btn-sm">
            Voir tous les étudiants <i class="bi bi-arrow-right"></i>
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Étudiant</th>
                        <th>Taux de présence</th>
                        <th>Moyenne ponctualité</th>
                        <th>Séances à l'heure</th>
                        <th>Séances en retard</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($topStudents as $row)
                        <tr>
                            <td class="ps-3">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle bg-light border d-flex align-items-center justify-content-center text-primary fw-bold" style="width: 36px; height: 36px; font-size: 0.85rem;">
                                        {{ mb_substr($row['student']->first_name, 0, 1) }}{{ mb_substr($row['student']->last_name, 0, 1) }}
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark">{{ $row['student']->full_name }}</div>
                                        <div class="text-muted small" style="font-size: 0.75rem;">{{ $row['student']->user?->email ?? 'Étudiant inscrit' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height: 6px; width: 80px;">
                                        <div class="progress-bar bg-success" role="progressbar" style="width: {{ $row['stats']['attendance_rate'] }}%"></div>
                                    </div>
                                    <span class="badge bg-success-subtle text-success fw-bold">{{ $row['stats']['attendance_rate'] }}%</span>
                                </div>
                            </td>
                            <td>
                                <span class="fw-bold text-primary fs-6">{{ number_format($row['stats']['average_score'], 1) }}</span><span class="text-muted small">/10</span>
                            </td>
                            <td>
                                <span class="badge bg-light text-success border border-success-subtle px-2 py-1">
                                    <i class="bi bi-check-circle me-1"></i>{{ $row['stats']['on_time_count'] }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-light text-warning border border-warning-subtle px-2 py-1">
                                    <i class="bi bi-clock-history me-1"></i>{{ $row['stats']['late_count'] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                <i class="bi bi-people d-block fs-3 mb-2 opacity-50"></i>
                                Aucun étudiant inscrit pour le moment.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/chart.umd.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Diagramme Donut Synthèse de la séance
    const donutCtx = document.getElementById('todayStatusDonut');
    if (donutCtx) {
        const onTime = {{ $todayStats['on_time_count'] }};
        const late = {{ $todayStats['late_count'] }};
        const pending = {{ $todayStats['pending_count'] }};
        const absents = {{ $absentsToday }};
        const total = onTime + late + pending + absents;

        new Chart(donutCtx, {
            type: 'doughnut',
            data: {
                labels: ['À l\'heure', 'En retard', 'En attente', 'Non émargés'],
                datasets: [{
                    data: total > 0 ? [onTime, late, pending, absents] : [0, 0, 0, 1],
                    backgroundColor: total > 0 
                        ? ['#10b981', '#f59e0b', '#06b6d4', '#e2e8f0'] 
                        : ['#f1f5f9', '#f1f5f9', '#f1f5f9', '#e2e8f0'],
                    borderWidth: 2,
                    borderColor: '#ffffff',
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return ` ${context.label}: ${context.raw}`;
                            }
                        }
                    }
                }
            }
        });
    }

    // 2. Évolution de la présence par séance
    @if($sessionTrend->count() > 0)
        const trendData = @json($sessionTrend);
        const trendCtx = document.getElementById('trendChart');
        if (trendCtx) {
            new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: trendData.map(d => d.date),
                    datasets: [{
                        label: 'Présences confirmées',
                        data: trendData.map(d => d.count),
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37, 99, 235, 0.1)',
                        tension: 0.35,
                        fill: true,
                        pointBackgroundColor: '#2563eb',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointRadius: 5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: { 
                            beginAtZero: true, 
                            ticks: { precision: 0 },
                            grid: { color: 'rgba(0, 0, 0, 0.05)' }
                        },
                        x: {
                            grid: { display: false }
                        }
                    }
                }
            });
        }
    @endif
});
</script>
@endpush
