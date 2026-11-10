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

<!-- === ADMINLTE SmallBox : 4 indicateurs clés du titulaire === -->
<div class="row g-3 mb-4 align-items-start">
    <!-- SmallBox 1 : Présences confirmées -->
    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('teacher.today') }}" class="small-box text-bg-success d-block text-decoration-none">
            <div class="inner">
                <h3>{{ $todayStats['confirmed_count'] }}</h3>
                <p>Présences confirmées</p>
                <span class="small-box-sub">{{ $todayStats['on_time_count'] }} à l'heure · séance du jour</span>
            </div>
            <i class="bi bi-person-check-fill small-box-icon"></i>
            <span class="small-box-footer">
                Ouvrir l'appel <i class="bi bi-arrow-right-circle"></i>
            </span>
        </a>
    </div>

    <!-- SmallBox 2 : Scans en attente -->
    <div class="col-sm-6 col-xl-3">
        <div class="small-box text-bg-warning">
            <div class="inner">
                <h3>{{ $todayStats['pending_count'] }}</h3>
                <p>Scans en attente</p>
                <span class="small-box-sub">À valider lors de l'appel nominal</span>
            </div>
            <i class="bi bi-hourglass-split small-box-icon"></i>
        </div>
    </div>

    <!-- SmallBox 3 : Taux moyen global -->
    <div class="col-sm-6 col-xl-3">
        <div class="small-box text-bg-info">
            <div class="inner">
                <h3>{{ $averageAttendanceRate }}<sup style="font-size: 1.1rem;">%</sup></h3>
                <p>Taux moyen global</p>
                <span class="small-box-sub">{{ $totalStudentsCount }} étudiants inscrits</span>
            </div>
            <i class="bi bi-pie-chart-fill small-box-icon"></i>
        </div>
    </div>

    <!-- SmallBox 4 : Cote moyenne du jour -->
    <div class="col-sm-6 col-xl-3">
        <div class="small-box text-bg-primary">
            <div class="inner">
                <h3>{{ number_format($todayStats['average_score'], 1) }}<sup style="font-size: 1.1rem;">/10</sup></h3>
                <p>Cote moyenne du jour</p>
                <span class="small-box-sub">{{ $todayStats['late_count'] }} retard(s) noté(s)</span>
            </div>
            <i class="bi bi-award-fill small-box-icon"></i>
        </div>
    </div>
</div>

<!-- === Section Graphiques (AdminLTE Card style, hauteurs indépendantes) === -->
<div class="row g-4 mb-4 align-items-start">
    <!-- Donut : Synthèse de la séance du jour -->
    <div class="col-lg-4">
        <div class="card-adminlte">
            <div class="card-header">
                <div class="card-title">
                    <i class="bi bi-pie-chart text-primary"></i>
                    Synthèse de la séance
                </div>
            </div>
            <div class="card-body d-flex flex-column align-items-center p-3">
                @php
                    $absentsToday = max(0, $totalStudentsCount - $todayStats['confirmed_count'] - $todayStats['pending_count']);
                @endphp
                <div style="position: relative; height: 210px; width: 100%;">
                    <canvas id="todayStatusDonut"></canvas>
                </div>
                <!-- Légende sous le donut -->
                <div class="w-100 mt-3 pt-3 border-top">
                    <div class="row g-2 text-center small">
                        <div class="col-6 col-sm-3">
                            <span class="d-block fw-bold text-success">{{ $todayStats['on_time_count'] }}</span>
                            <span class="text-muted" style="font-size: 0.72rem;">À l'heure</span>
                        </div>
                        <div class="col-6 col-sm-3">
                            <span class="d-block fw-bold text-warning">{{ $todayStats['late_count'] }}</span>
                            <span class="text-muted" style="font-size: 0.72rem;">Retards</span>
                        </div>
                        <div class="col-6 col-sm-3">
                            <span class="d-block fw-bold text-info">{{ $todayStats['pending_count'] }}</span>
                            <span class="text-muted" style="font-size: 0.72rem;">En attente</span>
                        </div>
                        <div class="col-6 col-sm-3">
                            <span class="d-block fw-bold text-secondary">{{ $absentsToday }}</span>
                            <span class="text-muted" style="font-size: 0.72rem;">Non émargés</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Courbe : Évolution du nombre de présents par séance -->
    <div class="col-lg-8">
        <div class="card-adminlte">
            <div class="card-header">
                <div class="card-title">
                    <i class="bi bi-graph-up text-primary"></i>
                    Évolution des présences par séance
                </div>
                <div class="card-tools">
                    <span class="badge bg-light text-muted border">Historique</span>
                </div>
            </div>
            <div class="card-body">
                @if($sessionTrend->count() > 0)
                    <div style="height: 250px;">
                        <canvas id="trendChart"></canvas>
                    </div>
                @else
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-bar-chart fs-1 d-block mb-2 text-secondary opacity-50"></i>
                        Les données s'afficheront après la première séance terminée.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- === Classement étudiants les plus réguliers (AdminLTE Card) === -->
<div class="card-adminlte mb-4">
    <div class="card-header">
        <div class="card-title">
            <i class="bi bi-trophy-fill text-warning"></i>
            Étudiants les plus réguliers
            <small class="text-muted fw-normal ms-2" style="font-size: 0.78rem;">Top assiduité — toutes séances confondues</small>
        </div>
        <div class="card-tools">
            <a href="{{ route('teacher.students.index') }}" class="btn btn-outline-primary btn-sm">
                Voir tous <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">#</th>
                        <th>Étudiant</th>
                        <th>Taux de présence</th>
                        <th>Moy. ponctualité</th>
                        <th>À l'heure</th>
                        <th>En retard</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($topStudents as $i => $row)
                        <tr>
                            <td class="ps-3 text-muted fw-bold" style="width: 40px;">
                                @if($i === 0)
                                    <i class="bi bi-trophy-fill text-warning"></i>
                                @elseif($i === 1)
                                    <i class="bi bi-trophy-fill text-secondary"></i>
                                @elseif($i === 2)
                                    <i class="bi bi-trophy-fill" style="color: #cd7f32;"></i>
                                @else
                                    {{ $i + 1 }}
                                @endif
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center fw-bold" style="width: 34px; height: 34px; font-size: 0.82rem; flex-shrink: 0;">
                                        {{ mb_substr($row['student']->first_name, 0, 1) }}{{ mb_substr($row['student']->last_name, 0, 1) }}
                                    </div>
                                    <div>
                                        <div class="fw-semibold text-dark">{{ $row['student']->full_name }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ $row['student']->user?->email ?? 'Étudiant inscrit' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress" style="height: 6px; width: 70px; flex-shrink: 0;">
                                        <div class="progress-bar bg-success" role="progressbar" style="width: {{ $row['stats']['attendance_rate'] }}%"></div>
                                    </div>
                                    <span class="badge bg-success-subtle text-success fw-bold border border-success-subtle">{{ $row['stats']['attendance_rate'] }}%</span>
                                </div>
                            </td>
                            <td>
                                <span class="fw-bold text-primary">{{ number_format($row['stats']['average_score'], 1) }}</span>
                                <span class="text-muted small">/10</span>
                            </td>
                            <td>
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                    <i class="bi bi-check-circle me-1"></i>{{ $row['stats']['on_time_count'] }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1">
                                    <i class="bi bi-clock-history me-1"></i>{{ $row['stats']['late_count'] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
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
