@extends('layouts.app')

@section('title', 'Archive des séances - WeAdmin')
@section('page-title', 'Archive des séances')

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
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold"><i class="bi bi-archive me-2"></i>Séances passées et clôturées</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Horaires</th>
                        <th>Présences confirmées</th>
                        <th>En attente</th>
                        <th>Statut</th>
                        <th class="text-end">Fiche d'appel</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sessions as $session)
                        <tr>
                            <td class="fw-bold">{{ $session->starts_at->translatedFormat('d F Y') }}</td>
                            <td>{{ $session->starts_at->format('H:i') }} - {{ $session->ends_at->format('H:i') }}</td>
                            <td><span class="badge bg-success">{{ $session->confirmed_count }} confirmée(s)</span></td>
                            <td>
                                @if($session->pending_count > 0)
                                    <span class="badge bg-warning text-dark">{{ $session->pending_count }} en attente</span>
                                @else
                                    <span class="text-muted small">0</span>
                                @endif
                            </td>
                            <td>
                                @if($session->effective_status === 'open')
                                    <span class="badge bg-success">En direct</span>
                                @elseif($session->effective_status === 'awaiting_close')
                                    <span class="badge bg-warning text-dark">Appel à clôturer</span>
                                @elseif($session->effective_status === 'scheduled')
                                    <span class="badge bg-info text-dark">Programmée</span>
                                @elseif($session->effective_status === 'cancelled')
                                    <span class="badge bg-secondary">Annulée</span>
                                @else
                                    <span class="badge bg-dark">Clôturée</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('teacher.archive.show', $session) }}" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-eye me-1"></i> Consulter l'appel
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                Aucune séance enregistrée pour le moment.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($sessions->hasPages())
        <div class="card-footer bg-white">
            {{ $sessions->links() }}
        </div>
    @endif
</div>
@endsection
