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

@section('content')
<div class="row mb-4">
    <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h4 class="mb-0 fw-bold"><i class="bi bi-mortarboard text-primary me-2"></i>Classement et assiduité des étudiants</h4>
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

<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold"><i class="bi bi-trophy-fill text-warning me-2"></i>Palmarès du cours ({{ $leaderboard->count() }} étudiants inscrits)</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 70px;">Rang</th>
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
                    @forelse($leaderboard as $idx => $row)
                        @php $st = $row['student']; $s = $row['stats']; @endphp
                        <tr>
                            <td class="fw-bold">
                                @if($idx === 0) <span class="badge bg-warning text-dark"><i class="bi bi-award-fill"></i> 1er</span>
                                @elseif($idx === 1) <span class="badge bg-secondary"><i class="bi bi-award-fill"></i> 2e</span>
                                @elseif($idx === 2) <span class="badge bg-danger"><i class="bi bi-award-fill"></i> 3e</span>
                                @else <span class="text-muted ps-2">{{ $idx + 1 }}</span>
                                @endif
                            </td>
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
                            <td colspan="11" class="text-center py-5 text-muted">
                                Aucun étudiant n'a encore été inscrit par confirmation de présence.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

