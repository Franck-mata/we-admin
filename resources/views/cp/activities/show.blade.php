@extends('layouts.app')

@section('title', 'Détail séance d\'activité - WeAdmin')
@section('page-title', 'Détail de la séance d\'activité')


@section('content')
<div class="row mb-4">
    <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <a href="{{ route('cp.activities.index') }}" class="text-decoration-none small text-muted">
                <i class="bi bi-arrow-left"></i> Retour aux activités
            </a>
            <h4 class="mb-0 fw-bold mt-1">{{ $session->course->title }}</h4>
            <div class="small text-muted">
                Séance du {{ $session->starts_at->translatedFormat('d F Y') }} | {{ $session->starts_at->format('H:i') }} - {{ $session->ends_at->format('H:i') }}
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('cp.activities.export-pdf', $session) }}" class="btn btn-outline-danger btn-sm" target="_blank">
                <i class="bi bi-file-earmark-pdf me-1"></i> Exporter PDF
            </a>
            <a href="{{ route('cp.activities.export-word', $session) }}" class="btn btn-outline-info btn-sm">
                <i class="bi bi-file-earmark-word me-1"></i> Exporter Word
            </a>
            <span class="badge bg-secondary p-2">Séance d'activité clôturée</span>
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
                        <th>Nom</th>
                        <th>Postnom</th>
                        <th>Prénom</th>
                        <th>Cote /10</th>
                        <th>Heure d'arrivée</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attendances as $att)
                        <tr>
                            <td class="fw-bold">{{ $att->student->last_name }}</td>
                            <td>{{ $att->student->middle_name ?? '-' }}</td>
                            <td>{{ $att->student->first_name }}</td>
                            <td><span class="badge bg-primary fs-6">{{ $att->score }}/10</span></td>
                            <td>{{ $att->arrived_at->format('H:i:s') }}</td>
                            <td>
                                @if($att->status === 'confirmed')
                                    <span class="badge bg-success">Confirmé</span>
                                @elseif($att->status === 'pending')
                                    <span class="badge bg-warning text-dark">En attente</span>
                                @else
                                    <span class="badge bg-danger">Annulé</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                Aucun scan enregistré pour cette séance.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
