@extends('layouts.app')

@section('title', 'Classement et Liste des étudiants - WeAdmin')
@section('page-title', 'Classement officiel des étudiants')

@section('sidebar-menu')
    <li class="nav-item">
        <a href="{{ route('teacher.dashboard') }}" class="nav-link">
            <i class="bi bi-speedometer2"></i> Tableau de bord
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.today') }}" class="nav-link">
            <i class="bi bi-calendar-check"></i> Appel d'aujourd'hui
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.sessions.index') }}" class="nav-link">
            <i class="bi bi-clock-history"></i> Séances
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.students.index') }}" class="nav-link active">
            <i class="bi bi-mortarboard-fill"></i> Liste des étudiants
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.cp-accounts.index') }}" class="nav-link">
            <i class="bi bi-people-fill"></i> Comptes CP / CPA
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.settings.edit') }}" class="nav-link">
            <i class="bi bi-gear-fill"></i> Réglages du cours
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.exports.index') }}" class="nav-link">
            <i class="bi bi-file-earmark-spreadsheet-fill"></i> Exports
        </a>
    </li>
@endsection

@push('styles')
    <style>
        .student-list-table {
            font-family: "Times New Roman", Times, serif;
            font-size: 1rem;
        }

        .student-list-table th,
        .student-list-table td,
        .student-list-table .badge {
            font-size: 1rem;
            white-space: nowrap;
        }
    </style>
@endpush

@section('content')
<div class="row mb-4">
    <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h4 class="mb-0 fw-bold">Liste & Assiduité des étudiants</h4>
            <div class="small text-muted">
                Règle RM-14 : Tri par taux de présence décroissant, moyenne /10 décroissante, puis nom alphabétique.
            </div>
        </div>
        <div>
            <a href="{{ route('teacher.exports.course.excel') }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-file-earmark-excel me-1"></i> Bilan Excel
            </a>
            <a href="{{ route('teacher.exports.course.pdf') }}" class="btn btn-outline-danger btn-sm" target="_blank">
                <i class="bi bi-file-earmark-pdf me-1"></i> Bilan PDF
            </a>
        </div>
    </div>
</div>

<!-- Récapitulatif global des étudiants -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="info-box">
            <span class="info-box-icon bg-primary"><i class="bi bi-people-fill"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Total étudiants inscrits</span>
                <span class="info-box-number">{{ $totalStudentsCount ?? $leaderboard->total() }}</span>
                <span class="info-box-sub">Effectif officiel du cours</span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="info-box">
            <span class="info-box-icon bg-success"><i class="bi bi-person-check-fill"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Taux moyen de présence</span>
                <span class="info-box-number">
                    @php
                        $avg = $leaderboard->total() > 0 ? round($leaderboard->getCollection()->avg(fn($r) => $r['stats']['attendance_rate']), 1) : 0;
                    @endphp
                    {{ $avg }}%
                </span>
                <span class="info-box-sub">Sur l'ensemble des séances</span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="info-box">
            <span class="info-box-icon bg-info"><i class="bi bi-mortarboard-fill"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Promotion assignée</span>
                <span class="info-box-number" style="font-size: 1.15rem;">
                    {{ \App\Models\Course::first()?->promotion ?? 'L2 LMD' }}
                </span>
                <span class="info-box-sub">Année {{ \App\Models\Course::first()?->academic_year ?? '2025-2026' }}</span>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold">
            <i class="bi bi-table me-2 text-primary"></i>Palmarès du cours ({{ $leaderboard->total() }} étudiant{{ $leaderboard->total() === 1 ? '' : 's' }} inscrit{{ $leaderboard->total() === 1 ? '' : 's' }})
        </h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 student-list-table">
                <thead class="table-light">
                    <tr>
                        <th>Nom</th>
                        <th>Postnom</th>
                        <th>Prénom</th>
                        <th>Taux présence</th>
                        <th>Moyenne /10</th>
                        <th>Séances comptabilisées</th>
                        <th>À l'heure</th>
                        <th>En retard</th>
                        <th>Abs. Justifiées</th>
                        <th>Abs. Non justifiées</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($leaderboard as $row)
                        @php $st = $row['student']; $s = $row['stats']; @endphp
                        <tr>
                            <td class="fw-bold">{{ $st->last_name }}</td>
                            <td>{{ $st->middle_name ?? '-' }}</td>
                            <td>{{ $st->first_name }}</td>
                            <td><span class="badge bg-success fs-6">{{ $s['attendance_rate'] }}%</span></td>
                            <td><strong>{{ number_format($s['average_score'], 1) }}/10</strong></td>
                            <td class="text-center">{{ $s['counted_sessions'] }}</td>
                            <td><span class="text-success fw-bold">{{ $s['on_time_count'] }}</span></td>
                            <td><span class="text-warning fw-bold">{{ $s['late_count'] }}</span></td>
                            <td><span class="badge bg-info text-dark">{{ $s['justified_count'] }}</span></td>
                            <td><span class="badge bg-danger">{{ $s['unjustified_count'] }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                Aucun étudiant n'est inscrit pour le moment.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($leaderboard->hasPages())
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2" aria-label="Pagination des étudiants">
            <span>Page {{ $leaderboard->currentPage() }} sur {{ $leaderboard->lastPage() }}</span>
            <div class="d-flex gap-2">
                @if($leaderboard->onFirstPage())
                    <span class="btn btn-outline-secondary disabled" aria-disabled="true">Précédent</span>
                @else
                    <a href="{{ $leaderboard->previousPageUrl() }}" class="btn btn-outline-secondary">Précédent</a>
                @endif
                @if($leaderboard->hasMorePages())
                    <a href="{{ $leaderboard->nextPageUrl() }}" class="btn btn-primary">Suivant</a>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection
