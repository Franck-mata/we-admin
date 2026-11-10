@extends('layouts.app')

@section('title', 'Historique de présence - WeAdmin')
@section('page-title', 'Mon historique de présence')

@section('sidebar-menu')
    <li class="nav-item">
        <a href="{{ route('student.dashboard') }}" class="nav-link">
            <i class="bi bi-speedometer2"></i> Mon tableau de bord
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('student.scan') }}" class="nav-link">
            <i class="bi bi-qr-code-scan"></i> Scanner le QR Code
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('student.history') }}" class="nav-link active">
            <i class="bi bi-clock-history"></i> Historique de présence
        </a>
    </li>
@endsection

@section('content')
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold"><i class="bi bi-clock-history me-2"></i>Mes présences enregistrées</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Cours</th>
                        <th>Heure d'arrivée</th>
                        <th>Cote /10</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attendances as $att)
                        <tr>
                            <td class="fw-bold">{{ $att->arrived_at->translatedFormat('d F Y') }}</td>
                            <td>{{ $att->classSession->course->title }}</td>
                            <td>{{ $att->arrived_at->format('H:i:s') }}</td>
                            <td>
                                @if($att->status === 'confirmed')
                                    <span class="badge bg-primary fs-6">{{ $att->score }}/10</span>
                                @elseif($att->status === 'pending')
                                    <span class="badge bg-warning text-dark border">Attente ({{ $att->score }}/10)</span>
                                @else
                                    <span class="badge bg-danger">0/10 (Annulé)</span>
                                @endif
                            </td>
                            <td>
                                @if($att->status === 'confirmed')
                                    <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Confirmé par le titulaire</span>
                                @elseif($att->status === 'pending')
                                    <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>En attente de confirmation</span>
                                @else
                                    <span class="badge bg-secondary"><i class="bi bi-x-circle me-1"></i>Annulé</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="bi bi-calendar-x fs-2 d-block mb-2 text-secondary"></i>
                                Vous n'avez encore validé aucune présence.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($attendances instanceof \Illuminate\Pagination\LengthAwarePaginator && $attendances->hasPages())
        <div class="card-footer bg-white">
            {{ $attendances->links() }}
        </div>
    @endif
</div>
@endsection

