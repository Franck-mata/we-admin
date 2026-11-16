@extends('layouts.app')

@section('title', 'Fiche de séance - WeAdmin')
@section('page-title', 'Fiche de séance archivée')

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
        <a href="{{ route('teacher.students.index') }}" class="nav-link">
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
            <a href="{{ route('teacher.sessions.index') }}" class="text-decoration-none small text-muted">
                <i class="bi bi-arrow-left"></i> Retour à la liste des séances
            </a>
            <h4 class="mb-0 fw-bold mt-1">Séance du {{ $session->starts_at->translatedFormat('d F Y') }}</h4>
            <div class="small text-muted">
                {{ $session->course->title }} | {{ $session->starts_at->format('H:i') }} - {{ $session->ends_at->format('H:i') }}
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('teacher.exports.session.excel', $session) }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
            </a>
            <a href="{{ route('teacher.exports.session.pdf', $session) }}" class="btn btn-outline-danger btn-sm" target="_blank">
                <i class="bi bi-file-earmark-pdf me-1"></i> Fiche PDF
            </a>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold"><i class="bi bi-person-check me-2"></i>Présences enregistrées ({{ $attendances->where('status', 'confirmed')->count() }} confirmées)</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nom et Prénom</th>
                        <th>Cote /10</th>
                        <th>Heure d'arrivée</th>
                        <th>Origine</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attendances as $att)
                        <tr>
                            <td class="fw-bold">{{ $att->student->full_name }}</td>
                            <td><span class="badge bg-primary fs-6">{{ $att->score }}/10</span></td>
                            <td>{{ $att->arrived_at->format('H:i:s') }}</td>
                            <td>
                                @if($att->source === 'qr') <span class="badge bg-info text-dark">Scan QR</span>
                                @elseif($att->source === 'cp_gate') <span class="badge bg-primary">Arrivée CP</span>
                                @elseif($att->source === 'cp_manual') <span class="badge bg-secondary">Ajout CP</span>
                                @else <span class="badge bg-dark">Titulaire</span>
                                @endif
                            </td>
                            <td>
                                @if($att->status === 'confirmed') <span class="badge bg-success">Confirmé</span>
                                @elseif($att->status === 'pending') <span class="badge bg-warning text-dark">En attente</span>
                                @else <span class="badge bg-danger">Annulé</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                Aucune présence enregistrée pour cette séance.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-danger"><i class="bi bi-person-x me-2"></i>Absents répertoriés ({{ $absents->count() }})</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nom et Prénom</th>
                        <th>Statut</th>
                        <th>Motif de justification</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($absents as $ab)
                        <tr>
                            <td class="fw-bold">{{ $ab->full_name }}</td>
                            <td>
                                @if($ab->is_justified)
                                    <span class="badge bg-info text-dark">Absence justifiée{{ $ab->absence_score !== null ? ' · '.$ab->absence_score.'/10' : '' }}</span>
                                @elseif($ab->absence_status === 'pending')
                                    <span class="badge bg-warning text-dark">Alerte en attente</span>
                                @elseif($ab->absence_status === 'rejected')
                                    <span class="badge bg-danger">Alerte refusée (0/10)</span>
                                @else
                                    <span class="badge bg-danger">Non justifiée (0/10)</span>
                                @endif
                            </td>
                            <td class="small text-muted">{{ $ab->justification_reason ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center py-4 text-muted">
                                Aucun absent.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
