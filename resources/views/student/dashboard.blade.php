@extends('layouts.app')

@section('title', 'Mon espace étudiant - WeAdmin')
@section('page-title', 'Mon tableau de bord')


@section('content')
@include('components.teams-card')

<!-- Bannière d'action Séance en direct -->
<div class="row mb-4">
    <div class="col-12">
        @if($activeSession)
            @if($hasScannedActiveSession)
                <div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center shadow-sm border-0">
                    <div>
                        <h6 class="alert-heading mb-1"><i class="bi bi-check-circle-fill me-1"></i> Présence enregistrée pour la séance d'aujourd'hui</h6>
                        <span class="small">
                            Statut : 
                            @if($activeAttendance?->status === 'confirmed')
                                <strong class="badge bg-success">Confirmé par l'enseignant</strong>
                            @else
                                <strong class="badge bg-warning text-dark">En attente de validation</strong>
                            @endif
                            · Cote obtenue : <span class="badge bg-primary fs-6">{{ $activeAttendance?->score ?? 0 }}/10</span>
                        </span>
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
            @if(isset($openActivitySession) && $openActivitySession && (! $activeSession || $openActivitySession->id !== $activeSession->id))
                <div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center shadow-sm border-0 mt-2">
                    <div>
                        <h6 class="alert-heading mb-1"><i class="bi bi-calendar-event me-1"></i> Activité CP en cours : {{ $openActivitySession->course->title }}</h6>
                        <span class="small">
                            @if($activeActivityAttendance)
                                Présence déjà enregistrée ({{ $activeActivityAttendance->score }}/10).
                            @else
                                Les scans pour cette activité sont ouverts jusqu'à {{ $openActivitySession->ends_at->format('H:i') }}.
                            @endif
                        </span>
                    </div>
                    @if(!$activeActivityAttendance)
                        <a href="{{ route('student.scan') }}" class="btn btn-primary btn-sm mt-2 mt-md-0">
                            <i class="bi bi-qr-code-scan me-1"></i> Scanner l'activité
                        </a>
                    @endif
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

<!-- === Cartes indicateurs étudiant : 4 indicateurs clairs === -->
<div class="row g-2 g-md-3 mb-4 align-items-start">
    <!-- InfoBox 1 : Moyenne /10 + taux d'assiduité -->
    <div class="col-6 col-xl-3">
        <div class="info-box">
            <span class="info-box-icon bg-primary">
                <i class="bi bi-trophy-fill"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">Moyenne</span>
                <span class="info-box-number">{{ number_format($stats['average_score'], 1) }}<small style="font-size: 0.95rem; font-weight: 500;">/10</small></span>
                <span class="info-box-sub">Assiduité : <strong>{{ $stats['attendance_rate'] }}%</strong></span>
            </div>
        </div>
    </div>

    <!-- InfoBox 2 : Cote à la une & Cumul points -->
    @php
        $lastHistory = !empty($stats['history']) ? end($stats['history']) : null;
        $lastScore = $lastHistory && $lastHistory['score'] !== null ? number_format($lastHistory['score'], 1) : '-';
        $totalCumul = $stats['total_score'] ?? 0;
        $maxPossible = ($stats['counted_sessions'] ?? 0) * 10;
    @endphp
    <div class="col-6 col-xl-3">
        <div class="info-box" style="border-left: 4px solid #6f42c1;">
            <span class="info-box-icon" style="background: linear-gradient(135deg, #6f42c1, #0d6efd); color: #fff;">
                <i class="bi bi-star-fill"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">Cote à la une</span>
                <span class="info-box-number" style="color: #6f42c1;">
                    {{ $lastScore }}<small style="font-size: 0.95rem; font-weight: 500;">/10</small>
                </span>
                <span class="info-box-sub text-truncate">
                    Cumul : <strong>{{ $totalCumul }}</strong>{{ $maxPossible > 0 ? " / {$maxPossible} pts" : ' pts' }}
                </span>
            </div>
        </div>
    </div>

    <!-- InfoBox 3 : À l'heure -->
    <div class="col-6 col-xl-3">
        <div class="info-box">
            <span class="info-box-icon bg-success">
                <i class="bi bi-check-circle-fill"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">À l'heure (10/10)</span>
                <span class="info-box-number" style="color: var(--bs-success-text-emphasis, #0a5c36);">{{ $stats['on_time_count'] }}</span>
                <span class="info-box-sub">Retards : <strong>{{ $stats['late_count'] }}</strong></span>
            </div>
        </div>
    </div>

    <!-- InfoBox 4 : Absences -->
    <div class="col-6 col-xl-3">
        <div class="info-box">
            <span class="info-box-icon bg-danger">
                <i class="bi bi-x-circle-fill"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">Absences</span>
                <span class="info-box-number" style="color: var(--bs-danger-text-emphasis, #842029);">{{ $stats['unjustified_count'] }}</span>
                <span class="info-box-sub">Justifiées : <strong>{{ $stats['justified_count'] }}</strong></span>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 align-items-start mb-4">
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

<!-- Rapport direct des présences récentes en temps réel -->
<div class="card-adminlte mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div class="card-title mb-0">
            <i class="bi bi-journal-check text-primary"></i>
            @php
                $studentAuditoireId = auth()->user()->auditoire_id ?? $student?->auditoire_id;
                $studentMainCourse = $studentAuditoireId
                    ? \App\Models\Course::where('type', 'main')->where('auditoire_id', $studentAuditoireId)->first()
                    : null;
            @endphp
            Présences cours officiel : {{ $studentMainCourse?->title ?? (auth()->user()->auditoire?->code ?? 'Cours de promotion') }}
        </div>
        <a href="{{ route('student.history') }}" class="btn btn-sm btn-outline-primary">
            Voir tout l'historique <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date de la séance</th>
                        <th>Horaires</th>
                        <th>Statut de présence</th>
                        <th>Cote obtenue</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentSessions as $s)
                        @php
                            $attendance = $s->attendances->first();
                            $justification = $s->absenceJustifications->first();
                            $isClosed = $s->effective_status === 'closed';
                        @endphp
                        <tr>
                            <td class="fw-bold">
                                {{ $s->starts_at->translatedFormat('d F Y') }}
                                @if($s->effective_status === 'open')
                                    <span class="badge bg-success ms-1"><i class="bi bi-broadcast"></i> En cours</span>
                                @endif
                            </td>
                            <td class="small text-muted">{{ $s->starts_at->format('H:i') }} - {{ $s->ends_at->format('H:i') }}</td>
                            <td>
                                @if($attendance)
                                    @if($attendance->status === 'confirmed')
                                        <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Présent (Confirmé)</span>
                                    @elseif($attendance->status === 'pending')
                                        <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Scan en attente de validation</span>
                                    @else
                                        <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Annulé</span>
                                    @endif
                                @elseif($justification && $justification->status === 'justified')
                                    <span class="badge bg-info text-dark"><i class="bi bi-shield-check me-1"></i>Absent justifié</span>
                                @elseif($justification && $justification->status === 'pending')
                                    <span class="badge bg-warning text-dark"><i class="bi bi-clock me-1"></i>Justification en attente</span>
                                @elseif($isClosed)
                                    <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Absent non justifié</span>
                                @else
                                    <span class="badge bg-secondary"><i class="bi bi-dash-circle me-1"></i>Non pointé</span>
                                @endif
                            </td>
                            <td>
                                @if($attendance && $attendance->status === 'confirmed')
                                    <span class="badge bg-primary fs-6">{{ $attendance->score }}/10</span>
                                @elseif($justification && $justification->status === 'justified' && $justification->score !== null)
                                    <span class="badge bg-info text-dark fs-6">{{ $justification->score }}/10</span>
                                @elseif($isClosed && ! $attendance && (! $justification || $justification->status !== 'justified'))
                                    <span class="badge bg-light text-danger border fs-6">0/10</span>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">
                                Aucune séance disponible.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if(isset($recentActivitySessions) && $recentActivitySessions->isNotEmpty())
<!-- Carte séparée : Présences aux Activités & Autres Cours (Gérées par CP) -->
<div class="card-adminlte mb-4">
    <div class="card-header bg-white">
        <div class="card-title mb-0">
            <i class="bi bi-calendar-event text-info"></i>
            Présences : Activités & Autres cours (Département / CP)
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Activité / Cours</th>
                        <th>Statut de présence</th>
                        <th>Cote</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentActivitySessions as $as)
                        @php
                            $att = $as->attendances->first();
                        @endphp
                        <tr>
                            <td class="fw-bold">{{ $as->starts_at->translatedFormat('d F Y') }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $as->course->title }}</span></td>
                            <td>
                                @if($att)
                                    @if($att->status === 'confirmed')
                                        <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Présent confirmé</span>
                                    @elseif($att->status === 'pending')
                                        <span class="badge bg-warning text-dark"><i class="bi bi-hourglass me-1"></i>En attente CP</span>
                                    @else
                                        <span class="badge bg-danger">Annulé</span>
                                    @endif
                                @else
                                    <span class="badge bg-secondary">Non pointé</span>
                                @endif
                            </td>
                            <td>
                                @if($att && $att->status === 'confirmed')
                                    <span class="badge bg-primary fs-6">{{ $att->score }}/10</span>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif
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
