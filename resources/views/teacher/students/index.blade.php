@extends('layouts.app')

@section('title', 'Classement et Liste des étudiants - WeAdmin')
@section('page-title', 'Classement officiel des étudiants')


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
        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if(isset($auditoires) && $auditoires->isNotEmpty())
                <form method="GET" action="{{ route('teacher.students.index') }}" class="d-flex align-items-center gap-1">
                    <label for="auditoire_id" class="small text-muted fw-semibold mb-0 d-none d-sm-inline">Auditoire :</label>
                    <select name="auditoire_id" id="auditoire_id" class="form-select form-select-sm" style="min-width: 130px;" onchange="this.form.submit()">
                        <option value="">Tous les auditoires</option>
                        @foreach($auditoires as $aud)
                            <option value="{{ $aud->id }}" @selected(($selectedAuditoireId ?? null) === $aud->id)>{{ $aud->code }}</option>
                        @endforeach
                    </select>
                    @if(!empty($selectedAuditoireId))
                        <a href="{{ route('teacher.students.index') }}" class="btn btn-sm btn-outline-secondary" title="Réinitialiser le filtre">
                            <i class="bi bi-x"></i>
                        </a>
                    @endif
                </form>
            @endif
            <a href="{{ route('teacher.students.quarantine.index') }}" class="btn btn-outline-warning btn-sm text-dark fw-semibold">
                <i class="bi bi-shield-exclamation me-1"></i> Doublons & Fantômes
                @if(($quarantinedCount ?? 0) > 0)
                    <span class="badge bg-danger ms-1">{{ $quarantinedCount }}</span>
                @endif
            </a>
            <a href="{{ route('teacher.exports.course.excel', !empty($selectedAuditoireId) ? ['auditoire_id' => $selectedAuditoireId] : []) }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-file-earmark-excel me-1"></i> Bilan Excel
            </a>
            <a href="{{ route('teacher.exports.course.pdf', !empty($selectedAuditoireId) ? ['auditoire_id' => $selectedAuditoireId] : []) }}" class="btn btn-outline-danger btn-sm" target="_blank">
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
                        <th>Auditoire</th>
                        <th>Taux présence</th>
                        <th>Moyenne /10</th>
                        <th>Séances comptabilisées</th>
                        <th>À l'heure</th>
                        <th>En retard</th>
                        <th>Abs. Justifiées</th>
                        <th>Abs. Non justifiées</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($leaderboard as $row)
                        @php $st = $row['student']; $s = $row['stats']; @endphp
                        <tr>
                            <td class="fw-bold">{{ $st->last_name }}</td>
                            <td>{{ $st->middle_name ?? '-' }}</td>
                            <td>{{ $st->first_name }}</td>
                            <td><span class="badge bg-secondary">{{ $st->auditoire?->code ?? 'AP2A' }}</span></td>
                            <td><span class="badge bg-success fs-6">{{ $s['attendance_rate'] }}%</span></td>
                            <td><strong>{{ number_format($s['average_score'], 1) }}/10</strong></td>
                            <td class="text-center">{{ $s['counted_sessions'] }}</td>
                            <td><span class="text-success fw-bold">{{ $s['on_time_count'] }}</span></td>
                            <td><span class="text-warning fw-bold">{{ $s['late_count'] }}</span></td>
                            <td><span class="badge bg-info text-dark">{{ $s['justified_count'] }}</span></td>
                            <td><span class="badge bg-danger">{{ $s['unjustified_count'] }}</span></td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editStudentModal{{ $st->id }}" title="Modifier">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" action="{{ route('teacher.students.quarantine', $st) }}" class="d-inline" onsubmit="return confirm('Placer cet étudiant en quarantaine ?');">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-warning text-dark" title="Mettre en quarantaine (doublon/fantôme)">
                                            <i class="bi bi-shield-exclamation"></i>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('teacher.students.destroy', $st) }}" class="d-inline" onsubmit="return confirm('Supprimer définitivement cet étudiant et ses présences ?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger" title="Supprimer définitivement">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>

                                <div class="modal fade text-start" id="editStudentModal{{ $st->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <form method="POST" action="{{ route('teacher.students.update', $st) }}">
                                            @csrf
                                            @method('PATCH')
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title fw-bold">Modifier l'étudiant</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold">Nom</label>
                                                        <input type="text" name="last_name" class="form-control" value="{{ $st->last_name }}" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold">Postnom</label>
                                                        <input type="text" name="middle_name" class="form-control" value="{{ $st->middle_name }}">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold">Prénom</label>
                                                        <input type="text" name="first_name" class="form-control" value="{{ $st->first_name }}" required>
                                                    </div>
                                                    @if(isset($auditoires) && $auditoires->isNotEmpty())
                                                        <div class="mb-3">
                                                            <label class="form-label small fw-bold">Auditoire</label>
                                                            <select name="auditoire_id" class="form-select" required>
                                                                @foreach($auditoires as $aud)
                                                                    <option value="{{ $aud->id }}" @selected($st->auditoire_id === $aud->id)>{{ $aud->code }} — {{ $aud->name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    @endif
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                                                    <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-center py-5 text-muted">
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
