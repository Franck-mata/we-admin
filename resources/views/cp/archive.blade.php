@extends('layouts.app')

@section('title', 'Historique des séances - CP - WeAdmin')
@section('page-title', 'Historique des séances')

@section('sidebar-menu')
    <li class="nav-item">
        <a href="{{ route('cp.dashboard') }}" class="nav-link">
            <i class="bi bi-speedometer2"></i> Tableau de bord
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('cp.qr') }}" class="nav-link">
            <i class="bi bi-qr-code"></i> Projection QR Code
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('cp.today') }}" class="nav-link">
            <i class="bi bi-list-check"></i> Scans d'aujourd'hui
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('cp.archive') }}" class="nav-link active">
            <i class="bi bi-archive"></i> Historique des séances
        </a>
    </li>
@endsection

@section('content')
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold"><i class="bi bi-archive me-2"></i>Séances du cours</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Ouverture scans</th>
                        <th>Début cours</th>
                        <th>Fin</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sessions as $session)
                        @php $status = $session->effective_status; @endphp
                        <tr>
                            <td class="fw-bold">{{ $session->starts_at->translatedFormat('d F Y') }}</td>
                            <td>{{ $session->opens_at->format('H:i') }}</td>
                            <td>{{ $session->starts_at->format('H:i') }}</td>
                            <td>{{ $session->ends_at->format('H:i') }}</td>
                            <td>
                                @if($status === 'open')
                                    <span class="badge bg-success">En direct</span>
                                @elseif($status === 'awaiting_close')
                                    <span class="badge bg-warning text-dark">Appel à clôturer</span>
                                @elseif($status === 'scheduled')
                                    <span class="badge bg-info text-dark">Programmée</span>
                                @elseif($status === 'cancelled')
                                    <span class="badge bg-secondary">Annulée</span>
                                @else
                                    <span class="badge bg-dark">Clôturée</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                Aucune séance enregistrée.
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
